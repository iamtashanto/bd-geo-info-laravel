<?php

declare(strict_types=1);

namespace TAShanto\BdGeoInfo\View\Components;

use Illuminate\Contracts\View\View;
use Illuminate\View\Component;
use TAShanto\BdGeoInfo\GeoInfo;
use TAShanto\BdGeoInfo\Support\Names;

final class AddressFields extends Component
{
    public function __construct(
        private readonly GeoInfo $geography,
        public readonly string $name = 'address',
        public readonly string $language = 'en',
        public readonly array $values = [],
        public readonly bool $showUnion = true,
        public readonly bool $showPostCode = true,
        public readonly bool $showStreet = true,
    ) {}

    public function render(): View
    {
        $labels = $this->language === 'bn'
            ? ['division' => 'বিভাগ', 'district' => 'জেলা', 'upazila' => 'উপজেলা', 'union' => 'ইউনিয়ন', 'postCode' => 'পোস্টকোড', 'street' => 'সড়ক ও বাড়ি']
            : ['division' => 'Division', 'district' => 'District', 'upazila' => 'Upazila', 'union' => 'Union', 'postCode' => 'Postal code', 'street' => 'Street address'];
        $divisions = $this->geography->getDivisions();
        $data = ['district' => [], 'upazila' => [], 'union' => [], 'postCode' => [], 'upazilaPostCodes' => []];

        foreach ($divisions as $division) {
            $districts = $this->geography->getDistricts($division['id']);
            $data['district'][$division['id']] = $this->geography->options($districts, $this->language);
            foreach ($districts as $district) {
                $upazilas = $this->geography->getUpazilas($district['id']);
                $data['upazila'][$district['id']] = $this->geography->options($upazilas, $this->language);
                $offices = $this->showPostCode ? $this->geography->getPostCodes(district: $district['id']) : [];
                $data['postCode'][$district['id']] = $this->officeOptions($offices);

                foreach ($upazilas as $upazila) {
                    if ($this->showUnion) {
                        $data['union'][$upazila['id']] = $this->geography->options(
                            $this->geography->getUnions($upazila['id']),
                            $this->language,
                        );
                    }

                    $query = Names::fold($upazila['name']);
                    $matchingOffices = array_filter($offices, static fn (array $office): bool =>
                        Names::fold($office['upazila']) === $query
                    );
                    if ($matchingOffices !== []) {
                        $data['upazilaPostCodes'][$upazila['id']] = $this->officeOptions($matchingOffices);
                    }
                }
            }
        }

        $selected = [];
        $options = [
            'division' => $this->geography->options($divisions, $this->language),
            'district' => [],
            'upazila' => [],
            'union' => [],
            'postCode' => [],
        ];
        $parents = ['district' => 'division', 'upazila' => 'district', 'union' => 'upazila', 'postCode' => 'district'];
        foreach ($options as $field => &$fieldOptions) {
            if (isset($parents[$field])) {
                $fieldOptions = $data[$field][$selected[$parents[$field]]] ?? [];
            }
            if ($field === 'postCode') {
                $fieldOptions = $data['upazilaPostCodes'][$selected['upazila']] ?? $fieldOptions;
            }
            $value = (string) ($this->values[$field] ?? '');
            $selected[$field] = in_array($value, array_column($fieldOptions, 'value'), true) ? $value : '';
        }
        unset($fieldOptions);

        return view('bd-geo-info::components.address-fields', [
            'labels' => $labels,
            'selectLabel' => $this->language === 'bn' ? 'নির্বাচন করুন' : 'Select',
            'options' => $options,
            'selected' => $selected,
            'dependentOptions' => $data,
        ]);
    }

    private function officeOptions(array $offices): array
    {
        $options = [];
        foreach ($offices as $office) {
            $options[$office['postCode']] ??= [
                'value' => $office['postCode'],
                'label' => $office['postCode'] . ' · ' . $office['postOffice'],
            ];
        }

        return array_values($options);
    }
}
