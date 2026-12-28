<?php

declare(strict_types=1);

namespace App\DTO;

final class SystemInfoDto
{
    public function __construct(
        public readonly string $cpu = '',
        public readonly string $ram = '',
        /**
         * List RAM.
         *
         * @var array<RamModuleDto>
         */
        public readonly array $ramModules = [],
        public readonly string $storage = '',
        /**
         * List StorageDevice.
         *
         * @var array<StorageDeviceDto>
         */
        public readonly array $storageDevices = [],
        public readonly string $gpu = '',
        public readonly string $motherboard = '',
        public readonly string $os = '',
        public readonly string $networkAddress = '',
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
            'cpu'             => $this->cpu,
            'ram'             => $this->ram,
            'ram_modules'     => array_map(static fn ($m) => $m->toArray(), $this->ramModules),
            'storage'         => $this->storage,
            'storage_devices' => array_map(fn($d) => $d->toArray(), $this->storageDevices),
            'gpu'             => $this->gpu,
            'motherboard'     => $this->motherboard,
            'os'              => $this->os,
            'network_address' => $this->networkAddress,
        ];
    }// end toArray()

     /**
      * From Array
      *
      * @param array<string, mixed> $data
      */
    public static function fromArray(array $data): self
    {
        $ramModules = array_map(
            static fn (array $m): RamModuleDto => RamModuleDto::fromArray($m),
            $data['ram_modules'] ?? []
        );

        $storageDevices = array_map(
            static fn (array $d): StorageDeviceDto => StorageDeviceDto::fromArray($d),
            $data['storage_devices'] ?? []
        );

        return new self(
            cpu: (string) ($data['cpu'] ?? ''),
            ram: (string) ($data['ram'] ?? ''),
            storage: (string) ($data['storage'] ?? ''),
            gpu: (string) ($data['gpu'] ?? ''),
            motherboard: (string) ($data['motherboard'] ?? ''),
            os: (string) ($data['os'] ?? ''),
            networkAddress: (string) ($data['network_address'] ?? ''),
            ramModules: $ramModules,
            storageDevices: $storageDevices,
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
