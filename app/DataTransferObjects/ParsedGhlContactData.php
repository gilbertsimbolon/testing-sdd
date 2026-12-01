<?php

namespace App\DataTransferObjects;

final readonly class ParsedGhlContactData
{
    /**
     * @param  array<int, string>  $tags
     * @param  array<int, array{id: mixed, key: mixed, value: mixed}>  $customFields
     */
    public function __construct(
        public ?string $id,
        public ?string $firstName,
        public ?string $lastName,
        public ?string $email,
        public ?string $phone,
        public ?string $dateOfBirth,
        public array $tags,
        public array $customFields,
        public ?bool $dnd,
        public ?string $companyName,
        public ?string $address1,
        public ?string $city,
        public ?string $state,
        public ?string $postalCode,
        public ?string $country,
        public ?string $website,
        public ?string $timezone,
        public ?string $source,
        public ?string $assignedTo,
        public ?string $dateAdded,
        public ?string $dateUpdated,
    ) {}

    public function fullName(): ?string
    {
        $name = trim(($this->firstName ?? '').' '.($this->lastName ?? ''));

        return $name === '' ? null : $name;
    }
}
