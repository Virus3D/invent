<?php

declare(strict_types=1);

namespace App\Service;

use App\DTO\RamModuleDto;
use App\DTO\StorageDeviceDto;
use App\DTO\SystemInfoDto;
use Symfony\Component\DomCrawler\Crawler;

use function in_array;

final class Aida64Parser
{
    private const SECTION_AIDA = 'AIDA64 Extreme';

    private const SECTION_SUMMARY = 'Суммарная информация';

    private const SECTION_PHYSICAL_DRIVES = 'Физические диски';

    private const SECTION_ATA = 'ATA';

    private const SECTION_SMART = 'SMART';

    /**
     * Парсит HTML-отчёт AIDA64 и возвращает DTO с данными.
     *
     * @param string $htmlContent Содержимое HTML-файла
     */
    public function parse(string $htmlContent): SystemInfoDto
    {
        $crawler = new Crawler($htmlContent);

        return new SystemInfoDto(
            // 1. Операционная система
            os: $this->extractOs($crawler),
            // 2. Материнская плата
            motherboard: $this->extractMotherboard($crawler),
            // 3. Процессор
            cpu: $this->extractCpu($crawler),
            // 4. Оперативная память
            ram: $this->extractRam($crawler),
            ramModules: $this->extractRamModules($crawler),
            // 5. Видеокарта (дискретная или встроенная – берём дискретную, если есть)
            gpu: $this->extractGpu($crawler),
            // 6. Накопитель (системный диск, с которого загружена ОС)
            storage: $this->extractSystemDrive($crawler),
            storageDevices: $this->extractStorageDevices($crawler),
            // 7. Сетевой адрес (MAC-адрес)
            networkAddress: $this->extractMacAddress($crawler),
        );
    }// end parse()

    /**
     * Извлечение ОС из раздела "Суммарная информация".
     */
    private function extractOs(Crawler $crawler): string
    {
        $summaryTable = $this->getSectionTable($crawler, self::SECTION_AIDA);

        if (! $summaryTable) {
            return '';
        }

        $value = $this->extractValueFromTable($summaryTable, 'Операционная система');

        return mb_trim($value);
    }// end extractOs()

    /**
     * Извлечение материнской платы.
     */
    private function extractMotherboard(Crawler $crawler): string
    {
        $summaryTable = $this->getSectionTable($crawler, self::SECTION_SUMMARY);

        if (! $summaryTable) {
            return '';
        }

        $value = $this->extractValueFromTable($summaryTable, 'Системная плата');

        return mb_trim($value);
    }// end extractMotherboard()

    /**
     * Извлечение процессора.
     */
    private function extractCpu(Crawler $crawler): string
    {
        $summaryTable = $this->getSectionTable($crawler, self::SECTION_SUMMARY);

        if (! $summaryTable) {
            return '';
        }

        $value = $this->extractValueFromTable($summaryTable, 'Тип ЦП');

        return mb_trim($value);
    }// end extractCpu()

    /**
     * Извлечение объёма и типа оперативной памяти.
     */
    private function extractRam(Crawler $crawler): string
    {
        $summaryTable = $this->getSectionTable($crawler, self::SECTION_SUMMARY);

        if (! $summaryTable) {
            return '';
        }

        $value = $this->extractValueFromTable($summaryTable, 'Системная память');

        return mb_trim($value);
    }// end extractRam()

    /**
     * Извлекает информацию о всех модулях оперативной памяти из секции SPD.
     *
     * @return RamModuleDto[]
     */
    private function extractRamModules(Crawler $crawler): array
    {
        $spdTable = $this->getSectionTable($crawler, 'SPD');

        if (! $spdTable) {
            return [];
        }

        /**
         * Массив для накопления данных о модулях памяти.
         *
         * @var array<int, array<string, string>> $builders
         */
        $builders = [];

        /**
         * Текущий обрабатываемый модуль памяти.
         *
         * @var array<string, string>|null $current
         */
        $current = null;

        foreach ($spdTable->filter('tr') as $row) {
            $cells = (new Crawler($row))->filter('td');

            if ($cells->count() < 2) {
                // Пропускаем строки без 2 ячеек (пустые или неполные).
                continue;
            }

            $firstCell = $cells->eq(1);

            // Заголовок модуля: "[ DIMM1: Patriot Memory PSD38G1600L2 ]".
            if ('dt' === $firstCell->attr('class') && preg_match('/\[ (DIMM\d+): (.+) \]/', $firstCell->text(), $m)) {
                // Сохраняем предыдущий модуль.
                if (null !== $current) {
                    $builders[] = $current;
                }

                $current = [
                    'slot'         => $m[1],
                    'manufacturer' => '',
                    'model'        => $m[2],
                    'size'         => '',
                    'type'         => '',
                    'speed'        => '',
                    'timings'      => '',
                    'voltage'      => '',
                ];

                continue;
            }

            // Если текущий модуль активен, извлекаем свойства.
            if (null === $current) {
                continue;
            }

            if ($cells->count() < 5) {
                // Пропускаем строки без 5 ячеек (пустые или неполные).
                continue;
            }

            $label = mb_trim($cells->eq(3)->text());
            $value = mb_trim($cells->eq(4)->text());

            // Сопоставляем метки с полями DTO.
            switch ($label) {
                case 'Фирма':
                case 'Производитель':
                    $current['manufacturer'] = $value;

                    break;

                case 'Размер модуля':
                    $current['size'] = $value;

                    break;

                case 'Тип памяти':
                    $current['type'] = $value;

                    break;

                case 'Скорость памяти':
                    $current['speed'] = $value;

                    break;

                case 'Напряжение модуля':
                    $current['voltage'] = $value;

                    break;
            }// end switch

            // Тайминги: строка вида "@ 800 МГц   11-11-11-28 (CL-RCD-RP-RAS) ...".
            if (preg_match('/@\s*\d+\s*(МГц|MHz)/u', $label) && preg_match('/^(\d+-\d+-\d+-\d+)/', $value, $tm)) {
                $current['timings'] = $tm[1];
            }
        }// end foreach

        // Добавляем последний модуль.
        if (null !== $current) {
            $builders[] = $current;
        }

        return array_map(
            static fn (array $b): RamModuleDto => new RamModuleDto(
                slot: $b['slot'],
                manufacturer: $b['manufacturer'],
                model: $b['model'],
                size: $b['size'],
                type: $b['type'],
                speed: $b['speed'],
                timings: $b['timings'],
                voltage: $b['voltage'],
            ),
            $builders
        );
    }// end extractRamModules()

    /**
     * Вспомогательный метод для извлечения значения из таблицы свойств модуля.
     *
     * @param Crawler $propTable Таблица свойств (обёртка над строками)
     * @param string  $label     Название свойства (например "Размер модуля")
     */
    private function extractFromPropertiesTable(Crawler $propTable, string $label): string
    {
        foreach ($propTable as $row) {
            $cells = (new Crawler($row))->filter('td');

            if ($cells->count() >= 5) {
                $rowLabel = mb_trim($cells->eq(3)->text());

                if ($rowLabel === $label) {
                    return mb_trim($cells->eq(4)->text());
                }
            }
        }

        return '';
    }// end extractFromPropertiesTable()

    /**
     * Извлечение видеокарты (дискретной, если есть, иначе интегрированной).
     */
    private function extractGpu(Crawler $crawler): string
    {
        $summaryTable = $this->getSectionTable($crawler, self::SECTION_SUMMARY);

        if (! $summaryTable) {
            return '';
        }

        // В таблице может быть несколько строк "Видеоадаптер".
        $rows      = $summaryTable->filter('tr');
        $gpuValues = [];

        foreach ($rows as $row) {
            $cells = (new Crawler($row))->filter('td');

            if ($cells->count() >= 5) {
                $label = mb_trim($cells->eq(3)->text());

                if ('Видеоадаптер' === $label) {
                    $value = mb_trim($cells->eq(4)->text());

                    if ($value) {
                        $gpuValues[] = $value;
                    }
                }
            }
        }

        // Приоритет: дискретные карты NVIDIA/AMD, затем Intel.
        $discrete = array_filter(
            $gpuValues,
            static fn ($v) => false !== mb_stripos($v, 'nvidia') || false !== mb_stripos($v, 'amd')
        );

        if (! empty($discrete)) {
            return reset($discrete);
        }

        // Если дискретной нет, берём первую попавшуюся (обычно Intel HD).
        return $gpuValues[0] ?? '';
    }// end extractGpu()

    /**
     * Определение системного диска (с буквой C:) и возврат модели + объёма.
     */
    private function extractSystemDrive(Crawler $crawler): string
    {
        $physicalTable = $this->getSectionTable($crawler, self::SECTION_PHYSICAL_DRIVES);

        if (! $physicalTable) {
            return '';
        }

        // Ищем строку заголовка диска, содержащую "C:".
        $rows = $physicalTable->filter('tr');

        foreach ($rows as $row) {
            $crawlerRow = new Crawler($row);
            $headerCell = $crawlerRow->filter('td.dt');

            if ($headerCell->count() > 0) {
                $headerText = $headerCell->text();

                if (str_contains($headerText, 'C:')) {
                    // Извлекаем модель и объём из заголовка вида:
                    // "[ Диск #1 - Patriot Blast (серийник) [111 ГБ] C: ]".
                    if (preg_match('/-\s*([^\[]+)\s*\[([^\]]+)\]/', $headerText, $matches)) {
                        $model = mb_trim($matches[1]);
                        $size  = mb_trim($matches[2]);

                        return "{$model} ({$size})";
                    }

                    break;
                }
            }
        }// end foreach

        return '';
    }// end extractSystemDrive()

    /**
     * Блок питания – в отчёте AIDA64 не предоставляется.
     */
    private function extractPowerSupply(Crawler $crawler): string
    {
        // В DMI есть раздел "Источники питания", но там пустые значения.
        return 'Не указан';
    }// end extractPowerSupply()

    /**
     * Извлекает MAC-адреса всех сетевых адаптеров.
     * Если адаптеров несколько, возвращает их через запятую.
     */
    private function extractMacAddress(Crawler $crawler): string
    {
        $macAddresses = [];

        // 1. Пробуем взять из раздела "Сеть Windows" – там есть таблица с сетевыми адаптерами.
        $networkTable = $this->getSectionTable($crawler, 'Сеть Windows');

        if ($networkTable) {
            // Ищем строки, содержащие "Аппаратный адрес".
            $rows = $networkTable->filter('tr');

            foreach ($rows as $row) {
                $cells = (new Crawler($row))->filter('td');

                if ($cells->count() >= 5) {
                    $label = mb_trim($cells->eq(3)->text());

                    if ('Аппаратный адрес' === $label) {
                        $mac = mb_trim($cells->eq(4)->text());

                        if (! empty($mac) && ! in_array($mac, $macAddresses)) {
                            $macAddresses[] = $mac;
                        }
                    }
                }
            }
        }

        // 2. Если в "Сеть Windows" не нашли, пробуем "Первичный адрес MAC" из суммарной информации
        if (empty($macAddresses)) {
            $summaryTable = $this->getSectionTable($crawler, self::SECTION_SUMMARY);

            if ($summaryTable) {
                $primaryMac = $this->extractValueFromTable($summaryTable, 'Первичный адрес MAC');

                if (! empty($primaryMac)) {
                    $macAddresses[] = $primaryMac;
                }
            }
        }

        return implode(', ', $macAddresses);
    }// end extractMacAddress()

    /**
     * Извлекает детальную информацию о всех физических накопителях.
     *
     * @return StorageDeviceDto[]
     */
    private function extractStorageDevices(Crawler $crawler): array
    {
        // 1. Получаем сырой список дисков из раздела "Физические диски".
        $physicalTable = $this->getSectionTable($crawler, self::SECTION_PHYSICAL_DRIVES);

        if (! $physicalTable) {
            return [];
        }

        /**
         * Массив для накопления данных о устройствах хранения.
         *
         * @var array<string, array<string, mixed>> $builders
         */
        $builders = [];

        foreach ($physicalTable->filter('tr td.dt') as $header) {
            $headerText = (new Crawler($header))->text();

            // Формат: "[ Диск #1 - Patriot Blast (A1AE076318DF00126420) [111 ГБ] C: ]".
            $pattern = '/\[ Диск #(\d+) - ([^\(\[]+)(?:\(([^)]+)\))?\s*\[([^\]]+)\](?:\s+([A-Z]:))?/u';

            if (! preg_match($pattern, $headerText, $matches)) {
                // Альтернативный паттерн для дисков без серийного номера или буквы.
                if (! preg_match('/\[ Диск #(\d+) - ([^\[\]]+)\[([^\]]+)\](?:\s+([A-Z]:))?/u', $headerText, $matches)) {
                    continue;
                }
            }

            $model  = mb_trim($matches[2]);
            $serial = $matches[3] ?? '';

            $builders[$model . $serial] = [
                'driveNumber'     => (int) $matches[1],
                'model'           => $model,
                'serialNumber'    => $serial,
                'interface'       => '',
                'capacity'        => mb_trim($matches[4]),
                'type'            => '',
                'formFactor'      => '',
                'smartStatus'     => '',
                'powerOnHours'    => '',
                'powerCycleCount' => '',
                'totalHostWrites' => '',
                'totalHostReads'  => '',
                'temperature'     => '',
                'firmwareVersion' => '',
                'controller'      => '',
                'flashType'       => '',
                'driveLetter'     => $matches[5] ?? '',
            ];
        }// end foreach

        if (empty($builders)) {
            return [];
        }

        /**
         * Ищет builder-ключ по модели (частичное совпадение в обе стороны).
         */
        $findKey = static function (string $model) use ($builders): ?string {
            foreach ($builders as $key => $b) {
                if (str_contains($b['model'], $model) || str_contains($model, $b['model'])) {
                    return $key;
                }
            }

            return null;
        };

        // 2. Обогащаем данными из раздела "ATA".
        $ataTable = $this->getSectionTable($crawler, self::SECTION_ATA);

        if ($ataTable) {
            foreach ($ataTable->filter('tr td.dt') as $header) {
                $headerText = (new Crawler($header))->text();

                // Заголовок: "[ Patriot Blast (A1AE076318DF00126420) ]".
                if (! preg_match('/\[ (.+?) \((.+?)\) \]/', $headerText, $matches)) {
                    continue;
                }

                $key = $findKey(mb_trim($matches[1]));

                if (null === $key) {
                    continue;
                }

                $propTable = $this->getNextRowTable($header);

                if (null === $propTable) {
                    continue;
                }

                $builders[$key]['interface']       = $this->extractFromPropertiesTable($propTable, 'Тип устройства');
                $builders[$key]['firmwareVersion'] = $this->extractFromPropertiesTable($propTable, 'Версия');

                // Тип: "SSD" → SSD; число (rpm) → HDD; иначе — что дали, или Unknown.
                $typeRaw = $this->extractFromPropertiesTable($propTable, 'Скорость вращения');

                if (false !== mb_stripos($typeRaw, 'SSD')) {
                    $builders[$key]['type'] = 'SSD';
                } elseif (is_numeric($typeRaw)) {
                    $builders[$key]['type'] = 'HDD';
                } else {
                    $builders[$key]['type'] = $typeRaw !== '' ? $typeRaw : 'Unknown';
                }

                $builders[$key]['formFactor'] = $this->extractFromPropertiesTable($propTable, 'Форм-фактор');
                $builders[$key]['controller'] = $this->extractFromPropertiesTable($propTable, 'Тип контроллера');
                $builders[$key]['flashType']  = $this->extractFromPropertiesTable($propTable, 'Тип флэш-памяти');
            }// end foreach
        }// end if

        // 3. Обогащаем данными из раздела "SMART".
        $smartTable = $this->getSectionTable($crawler, self::SECTION_SMART);

        if ($smartTable) {
            foreach ($smartTable->filter('tr td.dt') as $header) {
                $headerText = (new Crawler($header))->text();

                if (! preg_match('/\[ (.+?) \((.+?)\) \]/', $headerText, $matches)) {
                    continue;
                }

                $key = $findKey(mb_trim($matches[1]));

                if (null === $key) {
                    continue;
                }

                $attrTable = $this->getNextRowTable($header);

                if (null === $attrTable) {
                    continue;
                }

                foreach ($attrTable as $row) {
                    $cells = (new Crawler($row))->filter('td');

                    if ($cells->count() < 6) {
                        continue;
                    }

                    $attrName = mb_trim($cells->eq(1)->text());
                    $rawData  = mb_trim($cells->eq(5)->text());

                    switch ($attrName) {
                        case 'Power-On Hours Count':
                            $builders[$key]['powerOnHours'] = $rawData;

                            break;

                        case 'Power Cycle Count':
                            $builders[$key]['powerCycleCount'] = $rawData;

                            break;

                        case 'Lifetime Writes (GB)':
                        case 'Lifetime Writes to Flash':
                        case 'Host Writes (Sector Unit)':
                            $builders[$key]['totalHostWrites'] = $rawData;

                            break;

                        case 'Host Reads (Sector Unit)':
                            $builders[$key]['totalHostReads'] = $rawData;

                            break;

                        case 'Temperature':
                            if (preg_match('/(\d+)/', $rawData, $tempMatch)) {
                                $builders[$key]['temperature'] = $tempMatch[1] . ' °C';
                            }

                            break;

                        case 'SSD Life Remaining':
                        case 'SSD Life Left':
                            $builders[$key]['smartStatus'] = $rawData . '% remaining';

                            break;
                    }// end switch
                }// end foreach

                // Общий SMART-статус из сводки (если не был установлен по атрибуту).
                if (empty($builders[$key]['smartStatus'])) {
                    $summaryTable = $this->getSectionTable($crawler, self::SECTION_SUMMARY);
                    $globalSmart  = $summaryTable
                        ? $this->extractValueFromTable($summaryTable, 'SMART-статус жёстких дисков')
                        : '';

                    $builders[$key]['smartStatus'] = $globalSmart !== '' ? $globalSmart : 'OK';
                }
            }// end foreach
        }// end if

        return array_map(
            static fn (array $b): StorageDeviceDto => new StorageDeviceDto(
                model:            $b['model'],
                serialNumber:     $b['serialNumber'],
                interface:        $b['interface'],
                capacity:         $b['capacity'],
                type:             $b['type'],
                formFactor:       $b['formFactor'],
                smartStatus:      $b['smartStatus'],
                powerOnHours:     $b['powerOnHours'],
                powerCycleCount:  $b['powerCycleCount'],
                totalHostWrites:  $b['totalHostWrites'],
                totalHostReads:   $b['totalHostReads'],
                temperature:      $b['temperature'],
                firmwareVersion:  $b['firmwareVersion'],
                controller:       $b['controller'],
                flashType:        $b['flashType'],
                driveNumber:      $b['driveNumber'],
                driveLetter:      $b['driveLetter'],
            ),
            array_values($builders)
        );
    }// end extractStorageDevices()

    /**
     * Возвращает таблицу (Crawler по tr) из следующей строки после заголовка диска.
     * AIDA64 кладёт таблицу свойств/атрибутов в TR, идущий сразу за TR с dt-заголовком.
     */
    private function getNextRowTable(\DOMNode $headerCell): ?Crawler
    {
        $headerRow = $headerCell->parentNode;
        $nextRow   = $headerRow?->nextSibling;

        while ($nextRow && 'tr' !== $nextRow->nodeName) {
            $nextRow = $nextRow->nextSibling;
        }

        if (! $nextRow) {
            return null;
        }

        $table = (new Crawler($nextRow))->filter('table tr');

        return $table->count() > 0 ? $table : null;
    }// end getNextRowTable()

    /**
     * Находит таблицу, относящуюся к указанному разделу.
     *
     * @param string $sectionTitle Название раздела (например "Суммарная информация")
     */
    private function getSectionTable(Crawler $crawler, string $sectionTitle): ?Crawler
    {
        // Ищем все TD.pt, фильтруем по тексту.
        $headerCells = $crawler->filter('TD.pt');

        foreach ($headerCells as $cell) {
            if (mb_trim($cell->textContent) !== $sectionTitle) {
                continue;
            }

            // Поднимаемся до родительской таблицы заголовка.
            $parentTable = $cell;

            while ($parentTable && 'table' !== $parentTable->nodeName) {
                $parentTable = $parentTable->parentNode;
            }

            if (! $parentTable) {
                continue;
            }

            // Ищем следующую таблицу на том же уровне (таблицу данных).
            $dataTable = $parentTable->nextElementSibling;

            while ($dataTable && 'table' !== $dataTable->nodeName) {
                $dataTable = $dataTable->nextElementSibling;
            }

            if ($dataTable) {
                return new Crawler($dataTable);
            }
        }// end foreach

        return null;
    }// end getSectionTable()

    /**
     * Извлекает значение из таблицы по метке (label).
     * Метка находится в 4-м td (индекс 3), значение – в 5-м td (индекс 4).
     */
    private function extractValueFromTable(Crawler $table, string $label): string
    {
        $rows = $table->filter('TR');

        foreach ($rows as $row) {
            $cells = (new Crawler($row))->filter('TD');

            if (4 == $cells->count()) {
                $cellLabel = mb_trim($cells->eq(2)->text());

                if ($cellLabel === $label) {
                    return mb_trim($cells->eq(3)->text());
                }
            }

            if ($cells->count() >= 5) {
                $cellLabel = mb_trim($cells->eq(3)->text());

                if ($cellLabel === $label) {
                    return mb_trim($cells->eq(4)->text());
                }
            }
        }

        return '';
    }// end extractValueFromTable()
}// end class
