<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

$apply = in_array('--apply', $argv, true);
$unknownArguments = array_diff(array_slice($argv, 1), ['--apply', '--dry-run']);
if ($unknownArguments !== [] || (in_array('--apply', $argv, true) && in_array('--dry-run', $argv, true))) {
    fwrite(STDERR, "Usage: php database/assign_product_images.php [--dry-run|--apply]\n");
    exit(2);
}

require_once __DIR__ . '/../backend/php/db.php';

function imageFolderForProduct(array $product): string
{
    $name = strtolower($product['name']);
    $category = $product['category'];

    return match ($category) {
        'Body Parts' => match (true) {
            str_contains($name, 'mirror') => 'all_parts:side_mirror',
            str_contains($name, 'bumper') => 'all_parts:front_bumper',
            str_contains($name, 'wiper') => 'all_parts:windscreen_wiper_blade',
            str_contains($name, 'door handle') => 'all_parts:door_handle',
            str_contains($name, 'boot lid strut') => 'all_parts:boot_strut',
            str_contains($name, 'floor mat') => 'all_parts:floor_mat',
            default => 'mirrors_body_parts',
        },
        'Brakes' => match (true) {
            str_contains($name, 'pad') => 'all_parts:brake_pads',
            str_contains($name, 'shoe') => 'all_parts:brake_shoes',
            str_contains($name, 'disc rotor') => 'all_parts:brake_discs',
            str_contains($name, 'caliper rebuild') => 'all_parts:brake_caliper_repair_kit',
            str_contains($name, 'hand brake cable') => 'all_parts:handbrake_cable',
            str_contains($name, 'master cylinder') => 'all_parts:brake_master_cylinder',
            str_contains($name, 'abs sensor') => 'all_parts:abs_sensor',
            default => 'brakes',
        },
        'Cooling' => match (true) {
            str_contains($name, 'fan') => 'all_parts:radiator_fan',
            str_contains($name, 'thermostat') => 'all_parts:thermostat',
            str_contains($name, 'hose') => str_contains($name, 'lower')
                ? 'all_parts:radiator_hose_lower'
                : 'all_parts:radiator_hose_upper',
            str_contains($name, 'intercooler') => 'all_parts:intercooler',
            str_contains($name, 'radiator') => 'all_parts:radiator',
            default => 'radiators_filters',
        },
        'Electrical' => match (true) {
            str_contains($name, 'battery') => 'all_parts:car_battery',
            str_contains($name, 'alternator') => 'all_parts:alternator',
            str_contains($name, 'starter motor') => 'all_parts:starter_motor',
            str_contains($name, 'headlight bulb'), str_contains($name, 'headlight conversion') => 'all_parts:headlight_bulb',
            str_contains($name, 'ignition coil') => 'all_parts:ignition_coil',
            str_contains($name, 'horn') => 'all_parts:horn',
            str_contains($name, 'fuse') => 'all_parts:fuse_box',
            str_contains($name, 'map sensor') => 'all_parts:map_sensor',
            default => 'wiring_electronics',
        },
        'Engine Parts' => match (true) {
            str_contains($name, 'timing belt') => 'all_parts:timing_belt_kit',
            str_contains($name, 'timing chain') => 'all_parts:timing_chain',
            str_contains($name, 'gasket') && str_contains($name, 'head') => 'all_parts:cylinder_head_gasket',
            str_contains($name, 'spark plug') => 'all_parts:spark_plug',
            str_contains($name, 'injector cleaner') => 'all_parts:engine_degreaser',
            str_contains($name, 'throttle body') => 'all_parts:throttle_body',
            str_contains($name, 'oxygen sensor'), str_contains($name, 'o2 oxygen sensor') => 'all_parts:oxygen_sensor',
            str_contains($name, 'crankshaft position') => 'all_parts:crankshaft_position_sensor',
            str_contains($name, 'engine mount') => 'all_parts:engine_mount',
            str_contains($name, 'camshaft position') => 'all_parts:camshaft_position_sensor',
            str_contains($name, 'glow plug') => 'all_parts:glow_plug',
            str_contains($name, 'valve cover gasket') => 'all_parts:rocker_cover_gasket',
            str_contains($name, 'water pump') => 'all_parts:water_pump',
            str_contains($name, 'fuel pump') => 'all_parts:fuel_pump',
            default => 'engines',
        },
        'Filters' => match (true) {
            str_contains($name, 'cabin') => 'all_parts:cabin_air_filter',
            str_contains($name, 'air filter') => 'all_parts:air_filter',
            str_contains($name, 'diesel fuel filter') => 'all_parts:diesel_fuel_filter',
            str_contains($name, 'fuel filter') => 'all_parts:fuel_filter',
            str_contains($name, 'oil filter') => 'all_parts:oil_filter',
            str_contains($name, 'pcv valve') => 'all_parts:pcv_valve',
            str_contains($name, 'hydraulic filter') => 'tractor_tires_hydraulics',
            default => 'air_filters',
        },
        'Lubricants' => match (true) {
            str_contains($name, 'brake fluid') => 'all_parts:brake_fluid',
            str_contains($name, 'coolant'), str_contains($name, 'antifreeze') => 'all_parts:coolant',
            str_contains($name, 'power steering fluid') => 'all_parts:power_steering_fluid',
            str_contains($name, 'gear oil'), str_contains($name, 'atf'), str_contains($name, 'transmission fluid') => 'all_parts:gearbox_oil',
            str_contains($name, 'grease') => 'all_parts:grease',
            str_contains($name, 'flush') => 'all_parts:radiator_flush',
            default => 'all_parts:engine_oil',
        },
        'Suspension' => match (true) {
            str_contains($name, 'shock absorber front') => 'all_parts:front_shock_absorber',
            str_contains($name, 'shock absorber rear') => 'all_parts:rear_shock_absorber',
            str_contains($name, 'shock absorber') => 'all_parts:shock_absorber',
            str_contains($name, 'ball joint') => 'all_parts:lower_ball_joint',
            str_contains($name, 'bushing') => 'all_parts:control_arm_bush',
            str_contains($name, 'tie rod end inner') => 'all_parts:inner_tie_rod',
            str_contains($name, 'tie rod') => 'all_parts:outer_tie_rod_end',
            str_contains($name, 'strut mount') => 'all_parts:strut_mount',
            str_contains($name, 'sway bar link') => 'all_parts:stabilizer_link',
            str_contains($name, 'steering rack') => 'all_parts:steering_rack',
            str_contains($name, 'wheel bearing') => 'all_parts:wheel_bearing',
            str_contains($name, 'coil spring') => 'all_parts:coil_spring',
            str_contains($name, 'steering wheel') => 'all_parts:steering_wheel',
            str_contains($name, 'cv joint') => 'all_parts:cv_joint',
            default => 'suspension',
        },
        'Tools' => match (true) {
            str_contains($name, 'obd2') => 'all_parts:obd2_diagnostic_scanner',
            str_contains($name, 'jump starter') => 'all_parts:car_battery_charger',
            str_contains($name, 'floor jack') => 'all_parts:jack',
            str_contains($name, 'reverse camera') => 'all_parts:reverse_camera',
            str_contains($name, 'tow rope') => 'all_parts:towing_cable',
            str_contains($name, 'fire extinguisher') => 'all_parts:fire_extinguisher',
            str_contains($name, 'dash camera') => 'car_audio_screens',
            default => 'car_care_tools',
        },
        'Transmission' => str_contains($name, 'chain')
            ? 'bike_chains_sprockets'
            : 'gearbox_clutch',
        'Tyres & Wheels' => match (true) {
            str_contains($name, 'alloy wheel') => 'all_parts:alloy_wheel_rim',
            str_contains($name, 'inflator') => 'car_care_tools',
            str_contains($name, 'wheel nut') => 'all_parts:wheel_nuts',
            str_contains($name, 'puncture repair') => 'car_care_tools',
            str_contains($name, 'spare tyre') => 'all_parts:spare_tyre',
            str_contains($name, 'tyre') => 'all_parts:tyres',
            default => 'tires_wheels',
        },
        default => throw new RuntimeException("No image folder mapping for category: {$category}"),
    };
}

$projectRoot = dirname(__DIR__);
$datasetRoot = $projectRoot . '/frontend/images/auto_parts_dataset';
$db = getDB();
$products = $db->query('SELECT product_id, sku, name, category FROM products ORDER BY product_id')->fetchAll();
$folderUseCounts = [];
$assignments = [];

foreach ($products as $product) {
    $folder = imageFolderForProduct($product);
    if (str_starts_with($folder, 'all_parts:')) {
        $suffix = substr($folder, strlen('all_parts:'));
        $matchingFolders = array_values(array_filter(
            glob($datasetRoot . '/all_parts/*_' . $suffix, GLOB_ONLYDIR) ?: [],
            static fn(string $path): bool => preg_match('/^\d+_' . preg_quote($suffix, '/') . '$/', basename($path)) === 1
        ));
        if (count($matchingFolders) !== 1) {
            throw new RuntimeException("Expected one exact image folder for {$folder}; found " . count($matchingFolders));
        }
        $directory = $matchingFolders[0];
    } else {
        $directory = $datasetRoot . '/' . $folder;
    }

    if (!is_dir($directory)) {
        throw new RuntimeException("Product image folder does not exist: {$directory}");
    }
    $files = array_values(array_filter(
        glob($directory . '/*') ?: [],
        static fn(string $path): bool => is_file($path)
            && in_array(strtolower(pathinfo($path, PATHINFO_EXTENSION)), ['jpg', 'jpeg', 'png', 'webp'], true)
    ));
    sort($files, SORT_STRING);
    if ($files === []) {
        throw new RuntimeException("No product photos found in: {$directory}");
    }

    $key = $folder;
    $useCount = $folderUseCounts[$key] ?? 0;
    $folderUseCounts[$key] = $useCount + 1;
    $imagePath = str_replace($projectRoot . '/', '', $files[$useCount % count($files)]);
    $assignments[] = [
        'product_id' => (int)$product['product_id'],
        'sku' => $product['sku'],
        'name' => $product['name'],
        'category' => $product['category'],
        'image_url' => $imagePath,
        'folder' => $folder,
    ];
}

if (!$apply) {
    foreach ($assignments as $assignment) {
        printf("%s\t%s\t%s\t%s\n", $assignment['sku'], $assignment['category'] ?? '', $assignment['name'], $assignment['image_url']);
    }
    fwrite(STDERR, count($assignments) . " product photos planned. Re-run with --apply to update the database.\n");
    exit(0);
}

$db->beginTransaction();
try {
    $update = $db->prepare('UPDATE products SET image_url = ? WHERE product_id = ?');
    foreach ($assignments as $assignment) {
        $update->execute([$assignment['image_url'], $assignment['product_id']]);
        if ($update->rowCount() > 1) {
            throw new RuntimeException("Unexpected update count for product {$assignment['product_id']}");
        }
    }

    $verify = $db->query('SELECT product_id, image_url FROM products')->fetchAll();
    foreach ($verify as $product) {
        $absolutePath = $projectRoot . '/' . $product['image_url'];
        if (!is_file($absolutePath) || !str_contains($product['image_url'], '/auto_parts_dataset/')) {
            throw new RuntimeException("Product {$product['product_id']} does not point to a local dataset photo.");
        }
    }
    $db->commit();
} catch (Throwable $error) {
    if ($db->inTransaction()) {
        $db->rollBack();
    }
    throw $error;
}

printf("Updated %d products with real photos from frontend/images/auto_parts_dataset.\n", count($assignments));
foreach ($folderUseCounts as $folder => $count) {
    printf("%s: %d product(s)\n", $folder, $count);
}
