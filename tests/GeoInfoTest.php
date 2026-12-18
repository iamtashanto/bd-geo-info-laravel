<?php

declare(strict_types=1);

namespace TAShanto\BdGeoInfo\Tests;

use PHPUnit\Framework\TestCase;
use TAShanto\BdGeoInfo\GeoInfo;

final class GeoInfoTest extends TestCase
{
    public function test_complete_snapshot_and_bilingual_choices(): void
    {
        $geo = new GeoInfo();
        $divisions = $geo->getLocationTree()['divisions'];
        $count = ['districts' => 0, 'upazilas' => 0, 'unions' => 0];

        foreach ($divisions as $division) {
            foreach ($division['districts'] as $district) {
                $count['districts']++;
                self::assertSame($division['id'], $district['division_id']);
                foreach ($district['upazilas'] as $upazila) {
                    $count['upazilas']++;
                    self::assertSame($district['id'], $upazila['district_id']);
                    foreach ($upazila['unions'] as $union) {
                        $count['unions']++;
                        self::assertSame($upazila['id'], $union['upazilla_id']);
                    }
                }
            }
        }

        self::assertCount(8, $divisions);
        self::assertSame(['districts' => 64, 'upazilas' => 610, 'unions' => 4568], $count);
        self::assertCount(1355, $geo->getPostCodes());
        self::assertContains(['value' => '3', 'label' => 'ঢাকা'], $geo->options($geo->getDivisions(), 'bn'));
        self::assertSame([], $geo->getDistricts('invalid'));
        self::assertSame([], $geo->getUpazilas('invalid'));
        self::assertSame([], $geo->getUnions('invalid'));
    }

    public function test_search_and_filters(): void
    {
        $geo = new GeoInfo();
        self::assertSame('Dhaka', $geo->findLocation('Ｄｈａｋａ')['name']);
        self::assertSame('47', $geo->findLocation('ঢাকা', ['district'])['id']);
        self::assertSame('Chattagram', $geo->findLocation('Chittagong')['name']);
        self::assertSame('1', $geo->findLocation('Cumilla', ['district'])['id']);
        self::assertSame('1205', $geo->findLocation('1205', ['postcode'])['postCode']);
        self::assertSame([], $geo->searchLocations('Dhaka', districtId: '1'));
        self::assertSame([], $geo->searchLocations('---'));
        self::assertSame([], $geo->searchLocations('Dhaka', limit: 0));
        self::assertCount(1, $geo->searchLocations('dhaka', districtId: '47', limit: 1));
        self::assertCount(1, $geo->getPostCodes(district: 'ঢাকা', postCode: '1205'));
        self::assertNotEmpty($geo->getPostCodes(district: 'Cumilla'));
        self::assertSame([], $geo->getPostCodes(divisionId: '1', district: '47'));
    }

    public function test_formatting_and_validation(): void
    {
        $geo = new GeoInfo();
        $address = [
            'division' => '2', 'district' => '1', 'upazila' => '1',
            'union' => '1', 'postCode' => '3530', 'street' => ' Road 27 ',
        ];

        self::assertSame('Road 27, Subil, Debidwar, Comilla-3530, Chattagram', $geo->formatAddress($address));
        self::assertSame('Road 27, সুবিল, দেবিদ্বার, কুমিল্লা-3530, চট্টগ্রাম', $geo->formatAddress($address, 'bn'));
        self::assertSame('', $geo->formatAddress(['division' => '3', 'union' => '1']));
        self::assertTrue($geo->validateAddress($address)['valid']);
        self::assertTrue($geo->validateAddress(['division' => 'Chittagong', 'district' => 'কুমিল্লা'])['valid']);
        self::assertTrue($geo->validateAddress(['postCode' => '1205'])['valid']);
        self::assertArrayHasKey('union', $geo->validateAddress(['division' => '3', 'union' => '1'])['errors']);
        self::assertArrayHasKey('district', $geo->validateAddress(['district' => 'Dhak'])['errors']);
        self::assertArrayHasKey('postCode', $geo->validateAddress(['district' => '1', 'postCode' => '1205'])['errors']);
        self::assertFalse($geo->validateAddress(['postCode' => '0000'])['valid']);
        self::assertFalse($geo->validatePostCode("1205\n"));
    }

    public function test_places_and_distance(): void
    {
        $geo = new GeoInfo();
        $place = $geo->getPlaces(query: 'কুয়াকাটা', limit: 1)[0];
        self::assertSame('kuakata', strtolower($place['name']));
        self::assertSame($place['name'], $geo->getPlaces(query: 'Ｋｕａｋａｔａ', limit: 1)[0]['name']);
        self::assertCount(5, $geo->getPlaces(kind: 'beach', limit: 500));
        self::assertCount(500, $geo->getPlaces(limit: 1000));
        self::assertSame([], $geo->getPlaces(upazilaId: '1', districtId: '47'));
        self::assertSame([], $geo->getPlaces(query: '?'));

        $dhaka = ['latitude' => 23.8103, 'longitude' => 90.4125];
        $chattogram = ['latitude' => 22.3569, 'longitude' => 91.7832];
        self::assertEqualsWithDelta(213.95, $geo->distanceBetween($dhaka, $chattogram), 0.1);
        self::assertSame('Dhaka', $geo->findNearestLocation($dhaka, ['district'])['name']);
        self::assertNull($geo->findNearestLocation($dhaka, ['union']));
        self::assertNull($geo->findNearestLocation(['latitude' => 91, 'longitude' => 90]));
    }
}
