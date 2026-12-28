<?php

declare(strict_types=1);

namespace App\DTO;

final class StorageDeviceDto
{
    public function __construct(
        public readonly string $model = '',
        public readonly string $serialNumber = '',
        public readonly string $interface = '',
        public readonly string $capacity = '',
        public readonly string $type = '',
        public readonly string $formFactor = '',
        public readonly string $smartStatus = '',
        public readonly string $powerOnHours = '',
        public readonly string $powerCycleCount = '',
        public readonly string $totalHostWrites = '',
        public readonly string $totalHostReads = '',
        public readonly string $temperature = '',
        public readonly string $firmwareVersion = '',
        public readonly string $controller = '',
        public readonly string $flashType = '',
        public readonly int $driveNumber = 0,
        public readonly string $driveLetter = '',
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
            'model'             => $this->model,
            'serial_number'     => $this->serialNumber,
            'interface'         => $this->interface,
            'capacity'          => $this->capacity,
            'type'              => $this->type,
            'form_factor'       => $this->formFactor,
            'smart_status'      => $this->smartStatus,
            'power_on_hours'    => $this->powerOnHours,
            'power_cycle_count' => $this->powerCycleCount,
            'total_host_writes' => $this->totalHostWrites,
            'total_host_reads'  => $this->totalHostReads,
            'temperature'       => $this->temperature,
            'firmware_version'  => $this->firmwareVersion,
            'controller'        => $this->controller,
            'flash_type'        => $this->flashType,
            'drive_number'      => $this->driveNumber,
            'drive_letter'      => $this->driveLetter,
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
            model: (string) ($data['model'] ?? ''),
            serialNumber: (string) ($data['serial_number'] ?? ''),
            interface: (string) ($data['interface'] ?? ''),
            capacity: (string) ($data['capacity'] ?? ''),
            type: (string) ($data['type'] ?? ''),
            formFactor: (string) ($data['form_factor'] ?? ''),
            smartStatus: (string) ($data['smart_status'] ?? ''),
            powerOnHours: (string) ($data['power_on_hours'] ?? ''),
            powerCycleCount: (string) ($data['power_cycle_count'] ?? ''),
            totalHostWrites: (string) ($data['total_host_writes'] ?? ''),
            totalHostReads: (string) ($data['total_host_reads'] ?? ''),
            temperature: (string) ($data['temperature'] ?? ''),
            firmwareVersion: (string) ($data['firmware_version'] ?? ''),
            controller: (string) ($data['controller'] ?? ''),
            flashType: (string) ($data['flash_type'] ?? ''),
            driveNumber: (int) ($data['drive_number'] ?? 0),
            driveLetter: (string) ($data['drive_letter'] ?? ''),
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
