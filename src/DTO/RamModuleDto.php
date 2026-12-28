<?php

declare(strict_types=1);

namespace App\DTO;

final class RamModuleDto
{
    public function __construct(
        public readonly string $slot = '',
        public readonly string $manufacturer = '',
        public readonly string $model = '',
        public readonly string $size = '',
        public readonly string $type = '',
        public readonly string $speed = '',
        public readonly string $timings = '',
        public readonly string $voltage = '',
    ) {
    }// end __construct()

    /**
     * Summary of toArray
     *
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'slot'         => $this->slot,
            'manufacturer' => $this->manufacturer,
            'model'        => $this->model,
            'size'         => $this->size,
            'type'         => $this->type,
            'speed'        => $this->speed,
            'timings'      => $this->timings,
            'voltage'      => $this->voltage,
        ];
    }// end toArray()

    /**
     * From Array
     *
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            slot:         (string) ($data['slot'] ?? ''),
            manufacturer: (string) ($data['manufacturer'] ?? ''),
            model:        (string) ($data['model'] ?? ''),
            size:         (string) ($data['size'] ?? ''),
            type:         (string) ($data['type'] ?? ''),
            speed:        (string) ($data['speed'] ?? ''),
            timings:      (string) ($data['timings'] ?? ''),
            voltage:      (string) ($data['voltage'] ?? ''),
        );
    }// end fromArray()

    /**
     * Сериализация в массив для JSON.
     *
     * @return array<string, mixed>
     */
    public function jsonSerialize(): array
    {
        return $this->toArray();
    }// end jsonSerialize()
}// end class
