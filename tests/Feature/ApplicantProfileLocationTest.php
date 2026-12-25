<?php

namespace Tests\Feature;

use App\Models\Applicant;
use App\Models\Barangay;
use App\Models\City;
use App\Models\Municipality;
use App\Models\Province;
use App\Models\Region;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ApplicantProfileLocationTest extends TestCase
{
    use RefreshDatabase;

    public function test_profile_form_shows_searchable_region_and_barangay_fields(): void
    {
        $this->seedLocations();
        $applicant = $this->applicant();

        $this->actingAs($applicant, 'applicant')
            ->get('/applicant/personal-information')
            ->assertOk()
            ->assertSee('Region')
            ->assertSee('Barangay')
            ->assertSee('Region X (Northern Mindanao)')
            ->assertSee('js-location-search', false);
    }

    public function test_applicant_can_save_a_linked_region_province_city_and_barangay(): void
    {
        [$region, $province, $city, $barangay] = $this->seedLocations();
        $applicant = $this->applicant();

        $this->actingAs($applicant, 'applicant')
            ->put('/applicant/personal-information', [
                'fname' => 'Ana',
                'lname' => 'Reyes',
                'bdate' => '1998-04-12',
                'gender' => 'Female',
                'phone' => '09171234567',
                'address' => 'Zone 1',
                'region_id' => $region->id,
                'province_area' => 'independent',
                'locality' => 'c-'.$city->id,
                'barangay_id' => $barangay->id,
            ])
            ->assertRedirect(route('applicant.profile'));

        $this->assertDatabaseHas('applicant_profiles', [
            'applicant_id' => $applicant->id,
            'region_id' => $region->id,
            'city_id' => $city->id,
            'barangay_id' => $barangay->id,
            'muni' => 'City of Cagayan De Oro',
            'province' => null,
        ]);

        $municipality = Municipality::where('name', 'Opol')->first();
        $townBarangay = Barangay::where('municipality_id', $municipality->id)->first();

        $this->actingAs($applicant, 'applicant')
            ->from('/applicant/personal-information')
            ->put('/applicant/personal-information', [
                'fname' => 'Ana',
                'lname' => 'Reyes',
                'bdate' => '1998-04-12',
                'gender' => 'Female',
                'phone' => '09171234567',
                'region_id' => $region->id,
                'province_area' => 'p-'.$province->id,
                'locality' => 'm-'.$municipality->id,
                'barangay_id' => $barangay->id,
            ])
            ->assertRedirect('/applicant/personal-information')
            ->assertSessionHasErrors('barangay_id');

        $this->actingAs($applicant, 'applicant')
            ->put('/applicant/personal-information', [
                'fname' => 'Ana',
                'lname' => 'Reyes',
                'bdate' => '1998-04-12',
                'gender' => 'Female',
                'phone' => '09171234567',
                'region_id' => $region->id,
                'province_area' => 'p-'.$province->id,
                'locality' => 'm-'.$municipality->id,
                'barangay_id' => $townBarangay->id,
            ])
            ->assertRedirect(route('applicant.profile'));

        $this->assertDatabaseHas('applicant_profiles', [
            'applicant_id' => $applicant->id,
            'province_id' => $province->id,
            'municipality_id' => $municipality->id,
            'barangay_id' => $townBarangay->id,
            'muni' => 'Opol',
            'province' => 'Misamis Oriental',
            'city_id' => null,
        ]);
    }

    public function test_location_lookups_follow_the_table_relationships(): void
    {
        [$region, $province, $city] = $this->seedLocations();
        $applicant = $this->applicant();

        $this->actingAs($applicant, 'applicant')
            ->getJson('/applicant/locations/provinces?region_id='.$region->id)
            ->assertOk()
            ->assertJsonFragment(['id' => 'p-'.$province->id, 'text' => 'Misamis Oriental'])
            ->assertJsonFragment(['id' => 'independent']);

        $this->actingAs($applicant, 'applicant')
            ->getJson('/applicant/locations/localities?region_id='.$region->id.'&province_area=independent')
            ->assertOk()
            ->assertJsonFragment(['id' => 'c-'.$city->id, 'text' => 'City of Cagayan De Oro']);
    }

    /** @return array{0: Region, 1: Province, 2: City, 3: Barangay} */
    private function seedLocations(): array
    {
        $region = Region::create([
            'code' => '1000000000',
            'name' => 'Region X (Northern Mindanao)',
        ]);

        $province = Province::create([
            'region_id' => $region->id,
            'code' => '1043000000',
            'name' => 'Misamis Oriental',
        ]);

        $city = City::create([
            'region_id' => $region->id,
            'code' => '1043050000',
            'name' => 'City of Cagayan De Oro',
        ]);

        $municipality = Municipality::create([
            'region_id' => $region->id,
            'province_id' => $province->id,
            'code' => '1043180000',
            'name' => 'Opol',
        ]);

        $cityBarangay = Barangay::create([
            'city_id' => $city->id,
            'code' => '1043050001',
            'name' => 'Barangay 1',
        ]);

        Barangay::create([
            'municipality_id' => $municipality->id,
            'code' => '1043180001',
            'name' => 'Igpit',
        ]);

        return [$region, $province, $city, $cityBarangay];
    }

    private function applicant(): Applicant
    {
        $applicant = Applicant::create([
            'email' => 'applicant@example.com',
            'password' => 'Password1',
        ]);
        $applicant->profile()->create(['email' => $applicant->email]);

        return $applicant;
    }
}
