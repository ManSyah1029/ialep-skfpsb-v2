<?php

namespace Database\Seeders;

use App\Models\CalvingRecord;
use App\Models\CartItem;
use App\Models\Cattle;
use App\Models\CattleVoucher;
use App\Models\Coupon;
use App\Models\CustomerAddress;
use App\Models\DailyOperationLog;
use App\Models\GeneralSetting;
use App\Models\HealthRecord;
use App\Models\LiveCattleRequest;
use App\Models\MortalityRecord;
use App\Models\OperatingUnit;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\User;
use App\Services\InventoryService;
use App\Services\OrderService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Operating Units
        $balung = OperatingUnit::query()->updateOrCreate(
            ['code' => 'LSB'],
            ['name' => 'Ladang Sungai Balung', 'type' => 'estate', 'location' => 'Tawau, Sabah', 'is_active' => true]
        );
        $kawa = OperatingUnit::query()->updateOrCreate(
            ['code' => 'SKW'],
            ['name' => 'Sungai Kawa', 'type' => 'estate', 'location' => 'Tawau, Sabah', 'is_active' => true]
        );
        $skuc = OperatingUnit::query()->updateOrCreate(
            ['code' => 'SKUC'],
            ['name' => 'SKUC Breedlot', 'type' => 'breedlot', 'location' => 'Sabah', 'is_active' => true]
        );
        $feedlot = OperatingUnit::query()->updateOrCreate(
            ['code' => 'SKFL'],
            ['name' => 'SK Feedlot', 'type' => 'feedlot', 'location' => 'Sabah', 'is_active' => true]
        );
        $warehouse = OperatingUnit::query()->updateOrCreate(
            ['code' => 'SKWH'],
            ['name' => 'SKFPSB Commercial Warehouse', 'type' => 'warehouse', 'location' => 'Kota Kinabalu, Sabah', 'is_active' => true]
        );

        // 2. Users (3 Locked RBAC Roles)
        $admin = User::query()->updateOrCreate(
            ['email' => 'admin@ialep.test'],
            [
                'name' => 'System Administrator',
                'password' => 'password',
                'role' => User::ROLE_ADMIN,
                'phone' => '+60 88-000 001',
                'operating_unit_id' => null,
                'is_active' => true,
            ]
        );

        $staff = User::query()->updateOrCreate(
            ['email' => 'staff@ialep.test'],
            [
                'name' => 'Ladang Balung Staff',
                'password' => 'password',
                'role' => User::ROLE_STAFF,
                'phone' => '+60 89-000 002',
                'operating_unit_id' => $balung->id,
                'is_active' => true,
            ]
        );

        $customer = User::query()->updateOrCreate(
            ['email' => 'customer@ialep.test'],
            [
                'name' => 'Commercial Customer',
                'password' => 'password',
                'role' => User::ROLE_CUSTOMER,
                'phone' => '+60 12-000 0003',
                'operating_unit_id' => null,
                'is_active' => true,
            ]
        );

        // 3. General Settings
        $settings = [
            ['key' => 'company_name', 'value' => 'Sawit Kinabalu Farm Products Sdn. Bhd.', 'group' => 'company', 'description' => 'Registered company name'],
            ['key' => 'company_address', 'value' => 'Kota Kinabalu & Tawau Distribution Hubs, Sabah, Malaysia', 'group' => 'company', 'description' => 'Official company address'],
            ['key' => 'company_phone', 'value' => '+60 88-235 800', 'group' => 'company', 'description' => 'Primary contact phone'],
            ['key' => 'company_email', 'value' => 'sales@skfpsb-sabah.my', 'group' => 'company', 'description' => 'Customer support email'],
            ['key' => 'delivery_coverage', 'value' => 'Direct commercial dispatch across Tawau, Sandakan, Lahad Datu, and Kota Kinabalu.', 'group' => 'storefront', 'description' => 'Sabah delivery coverage areas shown in footer'],
            ['key' => 'operating_hours', 'value' => 'Mon-Fri, 08:00-17:00 MYT', 'group' => 'storefront', 'description' => 'Customer support operating hours'],
            ['key' => 'delivery_lead_time', 'value' => '2-4 working days across major Sabah hubs; bulk estate loads scheduled by warehouse dispatch.', 'group' => 'storefront', 'description' => 'Estimated dispatch and delivery lead time'],
            ['key' => 'return_policy_summary', 'value' => 'Report damaged, short-delivered, or cold-chain issues within 24 hours of receipt for replacement or refund.', 'group' => 'storefront', 'description' => 'Damaged/short-delivery return and refund summary'],
            ['key' => 'delivery_note', 'value' => 'Direct Sabah estate dispatch (2-4 working days). No extra fee added at checkout.', 'group' => 'storefront', 'description' => 'Delivery terms shown on product, cart, and checkout pages'],
            ['key' => 'default_low_stock_threshold', 'value' => '50', 'group' => 'inventory', 'description' => 'Default minimum stock threshold for low-stock alerts'],
            ['key' => 'stock_reservation_minutes', 'value' => '5', 'group' => 'payment', 'description' => 'Checkout stock reservation hold window in minutes'],
        ];
        foreach ($settings as $item) {
            GeneralSetting::setValue($item['key'], $item['value'], $item['group'], $item['description']);
        }

        // 4. Cattle Master Registry (16 base + 4 calves via LCC = 20 cattle, multi-generation lineage)
        // Generation 1 (Foundation Bulls & Cows)
        $bull1 = Cattle::query()->create(['tag_number' => 'SK-SKUC-0001', 'name' => 'Brahman Alpha', 'category' => 'bull', 'gender' => 'male', 'breed' => 'Brahman', 'coat_color' => 'Light Grey', 'date_of_birth' => '2020-03-15', 'birth_weight_kg' => 33.00, 'current_weight_kg' => 560.00, 'operating_unit_id' => $skuc->id, 'status' => 'active', 'created_by' => $staff->id]);
        $bull2 = Cattle::query()->create(['tag_number' => 'SK-SKUC-0002', 'name' => 'Nelore Titan', 'category' => 'bull', 'gender' => 'male', 'breed' => 'Nelore', 'coat_color' => 'White', 'date_of_birth' => '2020-08-10', 'birth_weight_kg' => 31.50, 'current_weight_kg' => 545.00, 'operating_unit_id' => $skuc->id, 'status' => 'active', 'created_by' => $staff->id]);
        $bull3 = Cattle::query()->create(['tag_number' => 'SK-LSB-0003', 'name' => 'KK Sultan', 'category' => 'bull', 'gender' => 'male', 'breed' => 'Kedah-Kelantan (KK)', 'coat_color' => 'Dark Brown', 'date_of_birth' => '2021-01-22', 'birth_weight_kg' => 24.50, 'current_weight_kg' => 410.00, 'operating_unit_id' => $balung->id, 'status' => 'active', 'created_by' => $staff->id]);

        $cow1 = Cattle::query()->create(['tag_number' => 'SK-LSB-0010', 'name' => 'Melati', 'category' => 'cow', 'gender' => 'female', 'breed' => 'Kedah-Kelantan (KK)', 'coat_color' => 'Brown', 'date_of_birth' => '2020-07-20', 'birth_weight_kg' => 23.00, 'current_weight_kg' => 338.00, 'operating_unit_id' => $balung->id, 'status' => 'active', 'created_by' => $staff->id]);
        $cow2 = Cattle::query()->create(['tag_number' => 'SK-SKW-0011', 'name' => 'Dahlia', 'category' => 'cow', 'gender' => 'female', 'breed' => 'Kedah-Kelantan (KK)', 'coat_color' => 'Dark Brown', 'date_of_birth' => '2020-11-11', 'birth_weight_kg' => 24.20, 'current_weight_kg' => 322.00, 'operating_unit_id' => $kawa->id, 'status' => 'active', 'created_by' => $staff->id]);
        $cow3 = Cattle::query()->create(['tag_number' => 'SK-SKUC-0012', 'name' => 'Kenanga', 'category' => 'cow', 'gender' => 'female', 'breed' => 'Brahman', 'coat_color' => 'Grey', 'date_of_birth' => '2021-04-05', 'birth_weight_kg' => 29.00, 'current_weight_kg' => 425.00, 'operating_unit_id' => $skuc->id, 'status' => 'active', 'created_by' => $staff->id]);
        $cow4 = Cattle::query()->create(['tag_number' => 'SK-LSB-0013', 'name' => 'Mawar', 'category' => 'cow', 'gender' => 'female', 'breed' => 'Nelore', 'coat_color' => 'Cream', 'date_of_birth' => '2021-09-18', 'birth_weight_kg' => 28.00, 'current_weight_kg' => 410.00, 'operating_unit_id' => $balung->id, 'status' => 'active', 'created_by' => $staff->id]);

        // Generation 2 (Offspring of Gen 1)
        $cow5 = Cattle::query()->create(['tag_number' => 'SK-LSB-0021', 'name' => 'Seroja', 'category' => 'cow', 'gender' => 'female', 'breed' => 'KK x Brahman', 'coat_color' => 'Light Brown', 'date_of_birth' => '2022-09-12', 'birth_weight_kg' => 26.00, 'current_weight_kg' => 345.00, 'sire_id' => $bull1->id, 'dam_id' => $cow1->id, 'operating_unit_id' => $balung->id, 'status' => 'active', 'created_by' => $staff->id]);
        $cow6 = Cattle::query()->create(['tag_number' => 'SK-SKW-0022', 'name' => 'Anggerik', 'category' => 'cow', 'gender' => 'female', 'breed' => 'KK x Nelore', 'coat_color' => 'Tan', 'date_of_birth' => '2023-02-04', 'birth_weight_kg' => 25.50, 'current_weight_kg' => 330.00, 'sire_id' => $bull2->id, 'dam_id' => $cow2->id, 'operating_unit_id' => $kawa->id, 'status' => 'active', 'created_by' => $staff->id]);
        $heifer1 = Cattle::query()->create(['tag_number' => 'SK-LSB-0031', 'name' => 'Cempaka', 'category' => 'heifer', 'gender' => 'female', 'breed' => 'KK x Brahman', 'coat_color' => 'Brown', 'date_of_birth' => '2024-06-14', 'birth_weight_kg' => 24.40, 'current_weight_kg' => 228.00, 'sire_id' => $bull1->id, 'dam_id' => $cow2->id, 'operating_unit_id' => $balung->id, 'status' => 'active', 'created_by' => $staff->id]);
        $heifer2 = Cattle::query()->create(['tag_number' => 'SK-SKUC-0032', 'name' => 'Teratai', 'category' => 'heifer', 'gender' => 'female', 'breed' => 'Brahman', 'coat_color' => 'Silver Grey', 'date_of_birth' => '2024-10-01', 'birth_weight_kg' => 27.80, 'current_weight_kg' => 215.00, 'sire_id' => $bull1->id, 'dam_id' => $cow3->id, 'operating_unit_id' => $skuc->id, 'status' => 'active', 'created_by' => $staff->id]);

        $steer1 = Cattle::query()->create(['tag_number' => 'SK-SKFL-0041', 'name' => null, 'category' => 'steer', 'gender' => 'male', 'breed' => 'KK x Brahman', 'coat_color' => 'Reddish Brown', 'date_of_birth' => '2024-03-08', 'birth_weight_kg' => 27.00, 'current_weight_kg' => 405.50, 'sire_id' => $bull1->id, 'dam_id' => $cow1->id, 'operating_unit_id' => $feedlot->id, 'status' => 'active', 'created_by' => $staff->id]);
        $steer2 = Cattle::query()->create(['tag_number' => 'SK-SKFL-0042', 'name' => null, 'category' => 'steer', 'gender' => 'male', 'breed' => 'KK x Nelore', 'coat_color' => 'White-Brown', 'date_of_birth' => '2024-04-19', 'birth_weight_kg' => 26.80, 'current_weight_kg' => 392.00, 'sire_id' => $bull2->id, 'dam_id' => $cow2->id, 'operating_unit_id' => $feedlot->id, 'status' => 'active', 'created_by' => $staff->id]);
        $steer3 = Cattle::query()->create(['tag_number' => 'SK-SKFL-0043', 'name' => null, 'category' => 'steer', 'gender' => 'male', 'breed' => 'Kedah-Kelantan (KK)', 'coat_color' => 'Black', 'date_of_birth' => '2024-07-11', 'birth_weight_kg' => 22.50, 'current_weight_kg' => 340.00, 'sire_id' => $bull3->id, 'dam_id' => $cow1->id, 'operating_unit_id' => $feedlot->id, 'status' => 'active', 'created_by' => $staff->id]);

        // Two animals that will be marked deceased via LMC
        $mortCattle1 = Cattle::query()->create(['tag_number' => 'SK-SKFL-0019', 'name' => null, 'category' => 'steer', 'gender' => 'male', 'breed' => 'Kedah-Kelantan (KK)', 'coat_color' => 'Black', 'date_of_birth' => '2023-09-01', 'current_weight_kg' => 280.00, 'sire_id' => $bull3->id, 'dam_id' => $cow1->id, 'operating_unit_id' => $feedlot->id, 'status' => 'active', 'created_by' => $staff->id]);
        $mortCattle2 = Cattle::query()->create(['tag_number' => 'SK-SKW-0029', 'name' => null, 'category' => 'calf', 'gender' => 'male', 'breed' => 'KK x Nelore', 'coat_color' => 'Grey', 'date_of_birth' => '2026-06-15', 'current_weight_kg' => 85.00, 'sire_id' => $bull2->id, 'dam_id' => $cow6->id, 'operating_unit_id' => $kawa->id, 'status' => 'active', 'created_by' => $staff->id]);

        // 5. 4 Calving Records (LCC — Generation 3 calves auto-registered!)
        $lcc1 = CalvingRecord::registerWithCalf([
            'dam_id' => $cow1->id, 'sire_id' => $bull1->id, 'operating_unit_id' => $balung->id,
            'calving_date' => now()->subDays(40)->format('Y-m-d'), 'birth_weight_kg' => 26.40, 'calving_ease' => 'normal',
            'calf_tag_number' => 'SK-LSB-0101', 'calf_name' => 'Bintang', 'calf_gender' => 'female',
            'calf_breed' => 'KK x Brahman', 'calf_coat_color' => 'Light Brown', 'remarks' => 'Healthy birth, colostrum verified.',
        ], $staff->id);
        $lcc1->approveBy($admin);

        $lcc2 = CalvingRecord::registerWithCalf([
            'dam_id' => $cow5->id, 'sire_id' => $bull2->id, 'operating_unit_id' => $balung->id,
            'calving_date' => now()->startOfMonth()->addDays(2)->format('Y-m-d'), 'birth_weight_kg' => 27.20, 'calving_ease' => 'normal',
            'calf_tag_number' => 'SK-LSB-0102', 'calf_name' => 'Suria', 'calf_gender' => 'male',
            'calf_breed' => 'KK x Nelore', 'calf_coat_color' => 'Cream', 'remarks' => 'Gen-3 calf from Seroja.',
        ], $staff->id);
        $lcc2->approveBy($admin);

        CalvingRecord::registerWithCalf([
            'dam_id' => $cow2->id, 'sire_id' => $bull1->id, 'operating_unit_id' => $kawa->id,
            'calving_date' => now()->subDays(5)->format('Y-m-d'), 'birth_weight_kg' => 28.10, 'calving_ease' => 'assisted',
            'calf_tag_number' => 'SK-SKW-0103', 'calf_name' => null, 'calf_gender' => 'male',
            'calf_breed' => 'KK x Brahman', 'calf_coat_color' => 'Grey', 'remarks' => 'Light manual assistance during delivery.',
        ], $staff->id);

        CalvingRecord::registerWithCalf([
            'dam_id' => $cow3->id, 'sire_id' => $bull2->id, 'operating_unit_id' => $skuc->id,
            'calving_date' => now()->subDays(2)->format('Y-m-d'), 'birth_weight_kg' => 30.50, 'calving_ease' => 'normal',
            'calf_tag_number' => 'SK-SKUC-0104', 'calf_name' => 'Puteri', 'calf_gender' => 'female',
            'calf_breed' => 'Brahman x Nelore', 'calf_coat_color' => 'White', 'remarks' => 'Strong calf, standing within 30 mins.',
        ], $staff->id);

        // 6. 6 Health & Treatment Records
        $healthEntries = [
            [$cow1->id, $balung->id, now()->subDays(25)->format('Y-m-d'), 'vaccination', 'Annual FMD & HS booster', 'Subcutaneous vaccination administered', 'FMD-HS Vaccine', '2 ml', 'Dr. Hafiz', null, 'recovered'],
            [$steer1->id, $feedlot->id, now()->subDays(8)->format('Y-m-d'), 'illness_treatment', 'Mild hoof rot on right hind limb', 'Hoof trimmed, copper sulfate footbath & antibiotic course', 'Oxytetracycline LA', '15 ml IM', 'Dr. Hafiz', now()->addDays(4)->format('Y-m-d'), 'ongoing'],
            [$heifer1->id, $balung->id, now()->subDays(16)->format('Y-m-d'), 'deworming', 'Quarterly parasite control', 'Oral anthelmintic drench', 'Albendazole 10%', '15 ml', 'En. Azman', null, 'recovered'],
            [$bull1->id, $skuc->id, now()->subDays(12)->format('Y-m-d'), 'routine_checkup', 'Breeding soundness & BCS check', 'Vitamin ADE injection & mineral supplement', 'Vit-ADE', '10 ml IM', 'Dr. Hafiz', null, 'recovered'],
            [$cow4->id, $balung->id, now()->subDays(4)->format('Y-m-d'), 'illness_treatment', 'Post-weaning mild mastitis', 'Intramammary infusion & anti-inflammatory', 'Cefapirin', '1 tube', 'Dr. Hafiz', now()->addDays(3)->format('Y-m-d'), 'ongoing'],
            [$steer2->id, $feedlot->id, now()->subDays(20)->format('Y-m-d'), 'vaccination', 'Pre-finishing clostridial vaccine', '2ml SC neck injection', 'Covexin 8', '2 ml', 'En. Azman', null, 'recovered'],
        ];
        foreach ($healthEntries as [$cid, $uid, $date, $type, $diag, $treat, $med, $dose, $vet, $follow, $st]) {
            HealthRecord::query()->create([
                'cattle_id' => $cid, 'operating_unit_id' => $uid, 'record_date' => $date,
                'record_type' => $type, 'diagnosis' => $diag, 'treatment_given' => $treat,
                'medication_name' => $med, 'dosage' => $dose, 'vet_or_officer_name' => $vet,
                'next_follow_up_date' => $follow, 'status' => $st, 'recorded_by' => $staff->id,
            ]);
        }

        // 7. 2 Mortality Records (LMC)
        $lmc1 = MortalityRecord::registerMortality([
            'cattle_id' => $mortCattle1->id, 'operating_unit_id' => $feedlot->id,
            'date_of_death' => now()->subDays(11)->format('Y-m-d'),
            'cause_of_death' => 'Acute ruminal tympany (bloat)',
            'post_mortem_findings' => 'Marked ruminal distension with frothy ingesta; secondary pulmonary congestion.',
            'organ_inspection_logs' => [
                'lungs' => 'Mild congestion', 'liver' => 'Normal', 'heart' => 'Normal',
                'rumen' => 'Severely distended with frothy gas', 'intestines' => 'Normal', 'spleen' => 'Normal', 'kidneys' => 'Normal',
            ],
            'carcass_disposal_method' => 'buried',
        ], $staff->id);
        $lmc1->approveBy($admin);

        MortalityRecord::registerMortality([
            'cattle_id' => $mortCattle2->id, 'operating_unit_id' => $kawa->id,
            'date_of_death' => now()->subDays(3)->format('Y-m-d'),
            'cause_of_death' => 'Suspected haemorrhagic septicaemia',
            'post_mortem_findings' => 'Submandibular oedema and petechial haemorrhages on serosal surfaces.',
            'organ_inspection_logs' => [
                'lungs' => 'Fibrinous pleuropneumonia', 'liver' => 'Mildly congested', 'heart' => 'Epicardial petechiae',
                'rumen' => 'Normal', 'intestines' => 'Mild enteritis', 'spleen' => 'Slightly enlarged', 'kidneys' => 'Normal',
            ],
            'carcass_disposal_method' => 'incinerated',
        ], $staff->id);

        // 8. 8 Daily Operation Logs
        $dailyLogs = [
            [$balung->id, now()->format('Y-m-d'), 'pasture_grazing', 'Block B2', null, null, 'Rotational grazing for breeding cows and heifers.', 48, 'completed'],
            [$feedlot->id, now()->format('Y-m-d'), 'driver_assignment', null, 'Mohd Faizal', 'SAB 4821 K', 'Transported 2.5 MT Napier grass from Ladang Sungai Balung to SK Feedlot.', null, 'completed'],
            [$kawa->id, now()->format('Y-m-d'), 'herd_inspection', 'Paddock A1', null, null, 'Morning body-condition and water trough inspection.', 34, 'completed'],
            [$skuc->id, now()->format('Y-m-d'), 'routine_task', null, null, null, 'Sanitize calving pens and replenish mineral lick blocks.', null, 'pending'],
            [$balung->id, now()->subDay()->format('Y-m-d'), 'pasture_grazing', 'Block C1', null, null, 'Moved lactating cows to rested Napier-Brachiaria paddock.', 28, 'completed'],
            [$feedlot->id, now()->subDay()->format('Y-m-d'), 'driver_assignment', null, 'Razak Ali', 'ST 5512 M', 'Delivered 40 bags PKC pellets from SKFPSB Commercial Warehouse.', null, 'completed'],
            [$kawa->id, now()->subDays(2)->format('Y-m-d'), 'routine_task', null, null, null, 'Fence perimeter repair along Sungai Kawa east boundary.', null, 'completed'],
            [$skuc->id, now()->subDays(2)->format('Y-m-d'), 'herd_inspection', 'Breeding Pen 2', null, null, 'Evening heat detection check on heifers.', 16, 'completed'],
        ];
        foreach ($dailyLogs as [$uid, $date, $type, $block, $driver, $plate, $desc, $head, $st]) {
            DailyOperationLog::query()->create([
                'operating_unit_id' => $uid, 'log_date' => $date, 'activity_type' => $type,
                'pasture_block' => $block, 'driver_name' => $driver, 'vehicle_plate' => $plate,
                'task_description' => $desc, 'cattle_headcount' => $head, 'status' => $st,
                'recorded_by' => $staff->id,
            ]);
        }

        // 9. 5 Vouchers across CTV, RECEIVAL, and SIV at all endorsement stages
        // V1: Approved & Locked CTV
        $v1 = CattleVoucher::createWithItems([
            'voucher_type' => CattleVoucher::TYPE_CTV, 'source_unit_id' => $balung->id, 'destination_unit_id' => $feedlot->id,
            'dispatch_at' => now()->subDays(10), 'vehicle_plate' => 'SAB 4821 K', 'driver_name' => 'Mohd Faizal',
            'driver_phone' => '+60 13-880 1122', 'remarks' => 'Scheduled grower transfer to SK Feedlot.',
        ], [['cattle_id' => $heifer1->id, 'weight_at_transfer_kg' => 228.00, 'condition_notes' => 'Healthy']], $staff->id);
        $v1->verifyBy($staff);
        $v1->witnessBy($staff);
        $v1->approveBy($admin);

        // V2: Approved & Locked SIV (marks steer3 as sold)
        $v2 = CattleVoucher::createWithItems([
            'voucher_type' => CattleVoucher::TYPE_SIV, 'source_unit_id' => $feedlot->id,
            'external_party_name' => 'Sabah Halal Meats Sdn. Bhd.', 'external_party_contact' => '+60 88-312 400',
            'dispatch_at' => now()->subDays(6), 'vehicle_plate' => 'SA 7740 D', 'driver_name' => 'Azhar Yusof',
            'remarks' => 'Completed commercial beef cattle sale.',
        ], [['cattle_id' => $steer3->id, 'weight_at_transfer_kg' => 340.00, 'condition_notes' => 'Fit for slaughter']], $staff->id);
        $v2->verifyBy($staff);
        $v2->witnessBy($staff);
        $v2->approveBy($admin);

        // V3: Witnessed SIV (ready for Admin approval)
        $v3 = CattleVoucher::createWithItems([
            'voucher_type' => CattleVoucher::TYPE_SIV, 'source_unit_id' => $feedlot->id,
            'external_party_name' => 'Tawau Fresh Meats Trading', 'external_party_contact' => '+60 89-771 220',
            'dispatch_at' => now()->subDay(), 'vehicle_plate' => 'ST 5512 M', 'driver_name' => 'Razak Ali',
            'remarks' => 'Awaiting final Admin endorsement.',
        ], [['cattle_id' => $steer1->id, 'weight_at_transfer_kg' => 405.50, 'condition_notes' => 'Prime finish']], $staff->id);
        $v3->verifyBy($staff);
        $v3->witnessBy($staff);

        // V4: Verified Cattle Receival Form
        $v4 = CattleVoucher::createWithItems([
            'voucher_type' => CattleVoucher::TYPE_RECEIVAL, 'source_unit_id' => null, 'destination_unit_id' => $balung->id,
            'external_party_name' => 'Borneo Agro Breeding Sdn. Bhd.', 'external_party_contact' => '+60 88-441 900',
            'dispatch_at' => now()->subHours(18), 'vehicle_plate' => 'SA 9023 P', 'driver_name' => 'Junaidi Kassim',
            'remarks' => 'Incoming breeding stock inspection.',
        ], [['cattle_id' => $cow4->id, 'weight_at_transfer_kg' => 410.00, 'condition_notes' => 'Tagged at gate']], $staff->id);
        $v4->verifyBy($staff);

        // V5: Issued CTV (awaiting verification)
        CattleVoucher::createWithItems([
            'voucher_type' => CattleVoucher::TYPE_CTV, 'source_unit_id' => $skuc->id, 'destination_unit_id' => $kawa->id,
            'dispatch_at' => now()->subHours(3), 'vehicle_plate' => 'SAB 3319 L', 'driver_name' => 'Mohd Faizal',
            'remarks' => 'Heifer transfer to Sungai Kawa breeding paddock.',
        ], [['cattle_id' => $heifer2->id, 'weight_at_transfer_kg' => 215.00, 'condition_notes' => 'Alert and healthy']], $staff->id);

        // 10. 12 Commercial Products across 4 categories & 8 Feeding Logs
        $catFeed = ProductCategory::query()->create(['name' => 'Animal Feed', 'slug' => 'animal-feed', 'description' => 'Forage, silage, and palm kernel pellets for cattle.', 'is_active' => true]);
        $catFert = ProductCategory::query()->create(['name' => 'Commercial Fertilizers', 'slug' => 'commercial-fertilizers', 'description' => 'Organic and palm-compost fertilizers.', 'is_active' => true]);
        $catPalm = ProductCategory::query()->create(['name' => 'Palm-Based Products', 'slug' => 'palm-based-products', 'description' => 'Palm kernel expeller and agricultural byproducts.', 'is_active' => true]);
        $catBeef = ProductCategory::query()->create(['name' => 'Processed Beef', 'slug' => 'processed-beef', 'description' => 'Chilled and frozen Sabah estate beef cuts.', 'is_active' => true]);

        $inv = app(InventoryService::class);

        $makeProduct = function (array $attrs, float $initialStock) use ($inv, $admin): Product {
            $p = Product::query()->create(array_merge($attrs, ['stock_quantity' => 0, 'is_active' => true]));
            $inv->addStock($p, $initialStock, $admin, 'Initial FYP demo warehouse stock');
            return $p;
        };

        // Feed items (Napier & Mineral Salt Lick will end below threshold for Low-Stock Alerts)
        $napier = $makeProduct(['product_category_id' => $catFeed->id, 'operating_unit_id' => $warehouse->id, 'sku' => 'FEED-NAP-50', 'name' => 'Napier Grass Chopped (50kg)', 'slug' => 'napier-grass-chopped-50kg', 'description' => 'Freshly chopped Napier grass forage (8-10% crude protein dry matter) packed in 50kg breathable estate sacks.', 'unit_of_measure' => '50kg bag', 'net_weight_kg' => 50, 'storage_type' => 'ambient', 'price' => 28.00, 'low_stock_threshold' => 50, 'is_feed_item' => true, 'image_path' => 'images/products/napier-grass.webp'], 125);
        $silage = $makeProduct(['product_category_id' => $catFeed->id, 'operating_unit_id' => $warehouse->id, 'sku' => 'FEED-SIL-40', 'name' => 'Corn Silage Bale (40kg)', 'slug' => 'corn-silage-bale-40kg', 'description' => 'Anaerobically fermented whole-plant corn silage (8.5% crude protein, high digestible energy) for dairy and beef cattle rations.', 'unit_of_measure' => '40kg bale', 'net_weight_kg' => 40, 'storage_type' => 'ambient', 'price' => 42.00, 'low_stock_threshold' => 40, 'is_feed_item' => true, 'image_path' => 'images/products/corn-silage.webp'], 280);
        $pkc = $makeProduct(['product_category_id' => $catFeed->id, 'operating_unit_id' => $warehouse->id, 'sku' => 'FEED-PKC-50', 'name' => 'Palm Kernel Pellets (50kg)', 'slug' => 'palm-kernel-pellets-50kg', 'description' => '15-17% crude protein palm kernel expeller pellets formulated for consistent feedlot finishing weight gain.', 'unit_of_measure' => '50kg bag', 'net_weight_kg' => 50, 'storage_type' => 'ambient', 'price' => 68.00, 'low_stock_threshold' => 50, 'is_feed_item' => true, 'image_path' => 'images/products/pke-pellets.webp'], 340);
        $mineral = $makeProduct(['product_category_id' => $catFeed->id, 'operating_unit_id' => $warehouse->id, 'sku' => 'FEED-MIN-10', 'name' => 'Mineral Salt Lick Block (10kg)', 'slug' => 'mineral-salt-lick-block-10kg', 'description' => 'Weather-resistant trace-mineral lick block (NaCl, Ca, P, Zn, Cu, Se) for pasture and feedlot pen supplementation.', 'unit_of_measure' => '10kg block', 'net_weight_kg' => 10, 'storage_type' => 'ambient', 'price' => 32.00, 'low_stock_threshold' => 30, 'is_feed_item' => true, 'image_path' => 'images/products/mineral-salt-lick.webp'], 45);

        // Fertilizers, Palm Products & Processed Beef
        $fert1 = $makeProduct(['product_category_id' => $catFert->id, 'operating_unit_id' => $warehouse->id, 'sku' => 'FERT-ORG-50', 'name' => 'SKFPSB Organic Palm Compost (50kg)', 'slug' => 'skfpsb-organic-palm-compost-50kg', 'description' => 'Balanced organic estate compost (NPK 2-2-3, >=45% organic matter) blended from composted oil palm biomass and cattle manure.', 'unit_of_measure' => '50kg bag', 'net_weight_kg' => 50, 'storage_type' => 'ambient', 'price' => 45.00, 'low_stock_threshold' => 50, 'is_feed_item' => false, 'image_path' => 'images/products/organic-compost.webp'], 220);
        $fert2 = $makeProduct(['product_category_id' => $catFert->id, 'operating_unit_id' => $warehouse->id, 'sku' => 'FERT-BIO-25', 'name' => 'Bio-Enriched Pasture Booster (25kg)', 'slug' => 'bio-enriched-pasture-booster-25kg', 'description' => 'Slow-release granular conditioner (NPK 8-4-6 with beneficial microbes) formulated for rapid tropical pasture grass recovery.', 'unit_of_measure' => '25kg bag', 'net_weight_kg' => 25, 'storage_type' => 'ambient', 'price' => 58.00, 'low_stock_threshold' => 30, 'is_feed_item' => false, 'image_path' => 'images/products/npk-fertilizer.webp'], 160);
        $fert3 = $makeProduct(['product_category_id' => $catFert->id, 'operating_unit_id' => $warehouse->id, 'sku' => 'FERT-EFB-40', 'name' => 'EFB Mulch Pellets (40kg)', 'slug' => 'efb-mulch-pellets-40kg', 'description' => 'Compressed empty fruit bunch mulch pellets (~2.5% K2O potassium focus) for moisture retention in oil palm and forage blocks.', 'unit_of_measure' => '40kg bag', 'net_weight_kg' => 40, 'storage_type' => 'ambient', 'price' => 36.00, 'low_stock_threshold' => 40, 'is_feed_item' => false, 'image_path' => 'images/products/dolomite-fertilizer.webp'], 190);
        $palm1 = $makeProduct(['product_category_id' => $catPalm->id, 'operating_unit_id' => $warehouse->id, 'sku' => 'PALM-PKE-1T', 'name' => 'Crude Palm Kernel Oil Cake (50kg)', 'slug' => 'crude-palm-kernel-oil-cake-pack', 'description' => 'Commercial expeller oil cake (~16% crude protein, ~7% residual oil) packed in 50kg industrial woven sacks.', 'unit_of_measure' => '50kg pack', 'net_weight_kg' => 50, 'storage_type' => 'ambient', 'price' => 120.00, 'low_stock_threshold' => 20, 'is_feed_item' => false, 'image_path' => 'images/products/palm-oil-pack.webp'], 95);
        $palm2 = $makeProduct(['product_category_id' => $catPalm->id, 'operating_unit_id' => $warehouse->id, 'sku' => 'PALM-SHL-50', 'name' => 'Palm Kernel Shell Biofuel (50kg)', 'slug' => 'palm-kernel-shell-biofuel-50kg', 'description' => 'Cleaned palm kernel shells (~4,200 kcal/kg calorific value, <12% moisture) for estate boilers and palm mill kilns.', 'unit_of_measure' => '50kg bag', 'net_weight_kg' => 50, 'storage_type' => 'ambient', 'price' => 35.00, 'low_stock_threshold' => 30, 'is_feed_item' => false, 'image_path' => 'images/products/pks-biofuel.webp'], 140);
        $beef1 = $makeProduct(['product_category_id' => $catBeef->id, 'operating_unit_id' => $warehouse->id, 'sku' => 'BEEF-TND-1KG', 'name' => 'Sabah Prime Beef Tenderloin (1kg)', 'slug' => 'sabah-prime-beef-tenderloin-1kg', 'description' => '0-4 C vacuum-sealed chilled whole tenderloin cut from SK Feedlot finishing cattle.', 'unit_of_measure' => 'kg', 'net_weight_kg' => 1, 'storage_type' => 'chilled', 'price' => 48.00, 'low_stock_threshold' => 25, 'is_feed_item' => false, 'image_path' => 'images/products/beef-tenderloin.webp'], 110);
        $beef2 = $makeProduct(['product_category_id' => $catBeef->id, 'operating_unit_id' => $warehouse->id, 'sku' => 'BEEF-BRS-2KG', 'name' => 'Estate Beef Brisket Pack (2kg)', 'slug' => 'estate-beef-brisket-pack-2kg', 'description' => '-18 C blast-frozen 2kg brisket pack portioned from SK Feedlot Sabah cattle.', 'unit_of_measure' => 'pack', 'net_weight_kg' => 2, 'storage_type' => 'frozen', 'price' => 72.00, 'low_stock_threshold' => 25, 'is_feed_item' => false, 'image_path' => 'images/products/beef-brisket.webp'], 22); // Low stock!
        $beef3 = $makeProduct(['product_category_id' => $catBeef->id, 'operating_unit_id' => $warehouse->id, 'sku' => 'BEEF-RBY-1KG', 'name' => 'Sabah Ribeye Steak Cut (1kg)', 'slug' => 'sabah-ribeye-steak-cut-1kg', 'description' => '0-4 C vacuum-sealed chilled ribeye cut from SK Feedlot grain-finished cattle.', 'unit_of_measure' => 'kg', 'net_weight_kg' => 1, 'storage_type' => 'chilled', 'price' => 64.00, 'low_stock_threshold' => 20, 'is_feed_item' => false, 'image_path' => 'images/products/beef-ribeye.webp'], 85);

        // 8 Feeding Logs (Napier drops 125 -> 35 [low!], Mineral drops 45 -> 20 [low!])
        $feedingData = [
            [$balung->id, $napier->id, now()->subDays(12)->format('Y-m-d'), 25, 84, 'Block B2', 'Morning chopped Napier ration'],
            [$kawa->id, $napier->id, now()->subDays(6)->format('Y-m-d'), 30, 62, 'Paddock A1', 'Supplemental forage feeding'],
            [$balung->id, $napier->id, now()->format('Y-m-d'), 35, 84, 'Block B2', 'Fresh morning Napier distribution'],
            [$feedlot->id, $silage->id, now()->subDays(9)->format('Y-m-d'), 20, 60, 'Feedlot Pen 1', 'Silage morning ration'],
            [$feedlot->id, $silage->id, now()->subDays(2)->format('Y-m-d'), 25, 60, 'Feedlot Pen 2', 'High-energy silage ration'],
            [$feedlot->id, $pkc->id, now()->subDays(5)->format('Y-m-d'), 18, 60, 'Feedlot Pen 1', 'Finishing PKC pellets'],
            [$feedlot->id, $pkc->id, now()->format('Y-m-d'), 22, 60, 'Feedlot Pen 2', 'Finishing PKC pellets'],
            [$skuc->id, $mineral->id, now()->subDays(3)->format('Y-m-d'), 25, 45, 'Breeding Pens', 'Mineral block replenishment'],
        ];
        foreach ($feedingData as [$uid, $pid, $date, $qty, $head, $pen, $rem]) {
            $inv->recordFarmFeeding([
                'operating_unit_id' => $uid, 'product_id' => $pid, 'feeding_date' => $date,
                'quantity_consumed' => $qty, 'cattle_headcount' => $head, 'pasture_or_pen' => $pen, 'remarks' => $rem,
            ], $staff);
        }

        // 11. Coupons, Customer Address & Live Cattle Requests
        $sawit10 = Coupon::query()->create(['code' => 'SAWIT10', 'discount_type' => 'percentage', 'discount_value' => 10.00, 'min_order_amount' => 0, 'is_active' => true]);
        Coupon::query()->create(['code' => 'WELCOME20', 'discount_type' => 'fixed', 'discount_value' => 20.00, 'min_order_amount' => 100.00, 'is_active' => true]);

        $customerAddr = CustomerAddress::query()->create([
            'user_id' => $customer->id, 'recipient_name' => 'Commercial Customer', 'phone' => '+60 12-000 0003',
            'address_line_1' => 'Lot 14, Jalan Tuaran Bypass', 'city' => 'Kota Kinabalu', 'state' => 'Sabah',
            'postal_code' => '88450', 'is_default' => true,
        ]);

        LiveCattleRequest::query()->create([
            'request_no' => 'LCR-2026-0001', 'user_id' => $customer->id, 'cattle_id' => $bull1->id,
            'requested_category' => 'bull', 'quantity' => 1, 'preferred_delivery_date' => now()->addDays(14)->format('Y-m-d'),
            'customer_notes' => 'Interested in Brahman Alpha for breeding program.',
            'quoted_price' => 6800.00, 'status' => 'quoted', 'reviewed_by' => $admin->id,
            'admin_notes' => 'Includes veterinary health clearance and official transfer and sales documentation (CTV/SIV).',
        ]);
        LiveCattleRequest::query()->create([
            'request_no' => 'LCR-2026-0002', 'user_id' => $customer->id, 'cattle_id' => null,
            'requested_category' => 'steer', 'quantity' => 5, 'preferred_delivery_date' => now()->addDays(21)->format('Y-m-d'),
            'customer_notes' => '5 steers ~350-400kg for year-end supply.', 'status' => 'pending',
        ]);

        // 12. 12 Sample Orders across the past 6 months for Dashboard Charts
        $previousStripeSecret = config('services.stripe.secret');
        config(['services.stripe.secret' => null]);

        try {
            $orderService = app(OrderService::class);
            $placeHistoricalPaidStripe = function (array $cartRows, int $monthsAgo, string $pi) use ($customer, $customerAddr, $orderService) {
                foreach ($cartRows as [$prod, $qty]) {
                    CartItem::query()->create(['user_id' => $customer->id, 'product_id' => $prod->id, 'quantity' => $qty]);
                }
                $order = $orderService->placeStripeOrder($customer, $customerAddr)['order'];
                $orderService->completeStripeOrder($order, $pi);
                $ts = $monthsAgo === 0
                    ? now()->subDays(2)
                    : now()->startOfMonth()->subMonths($monthsAgo)->addDays(10);
                $formattedTs = $ts->format('Y-m-d H:i:s');
                DB::table('orders')->where('id', $order->id)->update([
                    'order_status' => 'delivered',
                    'paid_at' => $formattedTs,
                    'created_at' => $formattedTs,
                    'updated_at' => $formattedTs,
                ]);
                return $order->fresh();
            };

            $placeHistoricalPaidStripe([[$fert1, 10], [$pkc, 5]], 5, 'pi_demo_m5');
            $placeHistoricalPaidStripe([[$palm1, 6], [$beef1, 8]], 4, 'pi_demo_m4');
            $placeHistoricalPaidStripe([[$silage, 12], [$fert2, 6]], 3, 'pi_demo_m3');
            $placeHistoricalPaidStripe([[$pkc, 15], [$beef3, 10]], 2, 'pi_demo_m2');
            $placeHistoricalPaidStripe([[$fert3, 14], [$palm2, 10]], 1, 'pi_demo_m1');
            $placeHistoricalPaidStripe([[$pkc, 8], [$beef1, 6]], 0, 'pi_demo_m0');

            // 2 Delivered & Paid COD orders (months -2 and -1)
            foreach ([2 => [[$silage, 6]], 1 => [[$fert1, 8], [$beef3, 4]]] as $mAgo => $rows) {
                foreach ($rows as [$prod, $qty]) {
                    CartItem::query()->create(['user_id' => $customer->id, 'product_id' => $prod->id, 'quantity' => $qty]);
                }
                $cod = $orderService->placeCodOrder($customer, $customerAddr);
                $ts = now()->startOfMonth()->subMonths($mAgo)->addDays(18);
                $formattedTs = $ts->format('Y-m-d H:i:s');
                DB::table('orders')->where('id', $cod->id)->update([
                    'order_status' => 'delivered',
                    'payment_status' => 'paid',
                    'paid_at' => $formattedTs,
                    'created_at' => $formattedTs,
                    'updated_at' => $formattedTs,
                ]);
                $cod->payment?->update(['status' => 'succeeded']);
            }

            // 1 Refunded Stripe Order (month -1)
            CartItem::query()->create(['user_id' => $customer->id, 'product_id' => $palm1->id, 'quantity' => 3]);
            $refunded = $orderService->placeStripeOrder($customer, $customerAddr)['order'];
            $orderService->completeStripeOrder($refunded, 'pi_demo_refund');
            $orderService->refundOrder($refunded, $admin, 'Customer requested cancellation before dispatch');
            $tsRef = now()->startOfMonth()->subMonth()->addDays(22);
            $formattedRefTs = $tsRef->format('Y-m-d H:i:s');
            DB::table('orders')->where('id', $refunded->id)->update([
                'paid_at' => $formattedRefTs,
                'created_at' => $formattedRefTs,
                'updated_at' => $formattedRefTs,
            ]);

            // 1 Confirmed COD Order (current month, unpaid)
            CartItem::query()->create(['user_id' => $customer->id, 'product_id' => $beef1->id, 'quantity' => 4]);
            $orderService->placeCodOrder($customer, $customerAddr, null, 'Call before arrival.');

            // 2 Unpaid Stripe Orders (near expiry)
            CartItem::query()->create(['user_id' => $customer->id, 'product_id' => $fert1->id, 'quantity' => 5]);
            $u1 = $orderService->placeStripeOrder($customer, $customerAddr)['order'];
            $u1->update(['reservation_expires_at' => now()->addMinutes(3)]);
            CartItem::query()->where('user_id', $customer->id)->delete();

            CartItem::query()->create(['user_id' => $customer->id, 'product_id' => $pkc->id, 'quantity' => 4]);
            $u2 = $orderService->placeStripeOrder($customer, $customerAddr, $sawit10)['order'];
            $u2->update(['reservation_expires_at' => now()->addMinutes(4)]);
            CartItem::query()->where('user_id', $customer->id)->delete();
        } finally {
            config(['services.stripe.secret' => $previousStripeSecret]);
        }
    }
}
