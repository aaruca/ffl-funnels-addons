<?php
/**
 * Contract checks against a real Google for WooCommerce (google-listings-and-ads)
 * copy. The Google Merchant Policy module relies on these upstream hooks, classes,
 * meta keys and priorities; an upstream change must fail CI instead of silently
 * weakening feed protection. Reads source files only, loads nothing.
 *
 * Run: php tests/smoke/google-merchant-gla-contract.php /path/to/google-listings-and-ads
 * Without a path (argument or FFLA_GLA_ROOT) the check is skipped.
 */

$root = $argv[1] ?? (getenv('FFLA_GLA_ROOT') ?: '');
if ($root === '') {
    echo "Google for WooCommerce contract: skipped (pass the plugin directory).\n";
    exit(0);
}
$root = rtrim($root, '/\\');

$checks = 0;
$failures = [];
$sources = [];

function gla_source(string $relative): string
{
    global $root, $sources, $failures;
    if (!array_key_exists($relative, $sources)) {
        $path = $root . '/' . $relative;
        $sources[$relative] = is_file($path) ? (string) file_get_contents($path) : null;
        if ($sources[$relative] === null) {
            $failures[] = "Missing file: $relative";
        }
    }
    return (string) $sources[$relative];
}

function expect_source(string $relative, string $pattern, string $label): ?array
{
    global $checks, $failures;
    $checks++;
    if (preg_match($pattern, gla_source($relative), $matches) !== 1) {
        $failures[] = "$label ($relative)";
        return null;
    }
    return $matches;
}

// Check ordered statements within one upstream method without loading its code.
// Ignore comments and formatting, but don't let matches spill into another method.
function expect_method_flow(string $relative, string $method, array $steps): void
{
    global $checks, $failures;
    $checks++;
    $pattern = '/^([ \t]*)(?:public|protected|private) function ' . preg_quote($method, '/') . '\s*\(.*?^\1\}/ms';
    if (!preg_match($pattern, gla_source($relative), $match)) {
        $failures[] = "Missing method $method ($relative)";
        return;
    }
    $body = '';
    foreach (token_get_all('<?php ' . $match[0]) as $token) {
        if (is_array($token) && in_array($token[0], [T_WHITESPACE, T_COMMENT, T_DOC_COMMENT], true)) {
            continue;
        }
        $body .= is_array($token) ? $token[1] : $token;
    }
    $offset = 0;
    foreach ($steps as $step) {
        $needle = preg_replace('/\s+/', '', $step);
        $pos = strpos($body, $needle, $offset);
        if ($pos === false) {
            $failures[] = "$method: expected $step in sequence ($relative)";
            return;
        }
        $offset = $pos + strlen($needle);
    }
}

$version = expect_source('google-listings-and-ads.php', "/define\(\s*'WC_GLA_VERSION'\s*,\s*'([^']+)'/", 'WC_GLA_VERSION is defined (dependency detection)');

// Enforce filters every sync-ready product list through this pre-filter.
expect_source('src/Product/ProductFilter.php', "/public function filter_sync_ready_products\(\s*array \\\$products\s*\)/", 'Sync-ready filter receives WC_Product[]');
expect_source('src/Product/ProductFilter.php', "/apply_filters\(\s*'woocommerce_gla_get_sync_ready_products_pre_filter'\s*,\s*\\\$products\s*\)/", 'Pre-filter hook applied to the product list');
expect_source('src/Product/ProductRepository.php', "/function find_sync_ready_products\(.*?product_filter->filter_sync_ready_products\(/s", 'Sync-ready queries pass through ProductFilter');

// The queued update job is wrapped by class, method and hook name.
expect_source('src/Jobs/UpdateProducts.php', "/namespace Automattic\\\\WooCommerce\\\\GoogleListingsAndAds\\\\Jobs;/", 'UpdateProducts namespace');
expect_source('src/Jobs/UpdateProducts.php', "/class UpdateProducts extends AbstractProductSyncerJob\b/", 'UpdateProducts class');
expect_source('src/Jobs/UpdateProducts.php', "/function get_name\(\)\s*:\s*string\s*\{\s*return 'update_products';/", 'Job name update_products');
expect_source('src/Jobs/AbstractProductSyncerJob.php', "/abstract class AbstractProductSyncerJob extends AbstractActionSchedulerJob\b/", 'Product syncer job uses the base Action Scheduler job');
expect_source('src/Jobs/AbstractActionSchedulerJob.php', "/add_action\(\s*\\\$this->get_process_item_hook\(\)\s*,\s*\[\s*\\\$this\s*,\s*'handle_process_items_action'\s*\]\s*\)/", 'Process hook registered at default priority with one argument');
expect_source('src/Jobs/AbstractActionSchedulerJob.php', "/public function handle_process_items_action\(\s*array \\\$items = \[\]\s*\)/", 'handle_process_items_action(array $items)');
expect_source('src/Jobs/AbstractActionSchedulerJob.php', "/return \"\{\\\$this->get_hook_base_name\(\)\}process_item\";/", 'Process hook suffix');
expect_source('src/Jobs/AbstractActionSchedulerJob.php', "/return \"\{\\\$this->get_slug\(\)\}\/jobs\/\{\\\$this->get_name\(\)\}\/\";/", 'Job hook base gla/jobs/<name>/');
expect_source('src/PluginHelper.php', "/function get_slug\(\)\s*:\s*string\s*\{[^}]*return 'gla';/s", 'Plugin slug gla');

// Feed exclusion and removal meta.
expect_source('src/PluginHelper.php', "/function get_meta_key_prefix\(\)\s*:\s*string\s*\{[^}]*return \"_wc_\{\\\$this->get_slug\(\)\}\";/s", 'Meta prefix _wc_gla');
expect_source('src/PluginHelper.php', "/return \"\{\\\$prefix\}_\{\\\$key\}\";/", 'Meta key format <prefix>_<key>');
foreach (['KEY_VISIBILITY' => 'visibility', 'KEY_GOOGLE_IDS' => 'google_ids', 'KEY_SYNCED_AT' => 'synced_at'] as $constant => $value) {
    expect_source('src/Product/ProductMetaHandler.php', "/const $constant\s*=\s*'$value';/", "ProductMetaHandler::$constant");
}
expect_source('src/Value/ChannelVisibility.php', "/const DONT_SYNC_AND_SHOW\s*=\s*'dont-sync-and-show';/", 'Channel visibility value dont-sync-and-show');
expect_source('src/Value/ChannelVisibility.php', "/const SYNC_AND_SHOW\s*=\s*'sync-and-show';/", 'Channel visibility value sync-and-show');
expect_source('src/Product/ProductHelper.php', "/function is_sync_ready\(.*?ChannelVisibility::DONT_SYNC_AND_SHOW !== \\\$this->get_channel_visibility\(\s*\\\$product\s*\)/s", 'Excluded visibility makes a product not sync-ready');
expect_source('src/Product/ProductHelper.php', "/function is_product_synced\(.*?get_synced_at\(.*?get_google_ids\(/s", 'Synced means synced_at plus Google IDs');
expect_source('src/Product/BatchProductHelper.php', "/!\s*\\\$this->product_helper->is_sync_ready\(\s*\\\$product\s*\)/", 'Every push re-checks sync readiness');

// Uploads and removals are delegated to Google's own lifecycle; our save hook runs before it.
expect_source('src/Product/SyncerHooks.php', "/namespace Automattic\\\\WooCommerce\\\\GoogleListingsAndAds\\\\Product;/", 'SyncerHooks namespace');
expect_source('src/Product/SyncerHooks.php', "/add_action\(\s*'woocommerce_update_product'\s*,\s*\[\s*\\\$this\s*,\s*'update_by_object'\s*\]\s*,\s*90\s*,\s*2\s*\)/", 'SyncerHooks::update_by_object on woocommerce_update_product at 90 (after our 80)');
expect_source('src/Product/SyncerHooks.php', "/public function pre_delete\(\s*int \\\$product_id\s*\)/", 'SyncerHooks::pre_delete(int)');
expect_source('src/Product/SyncerHooks.php', "/public function delete\(\s*int \\\$product_id\s*\)/", 'SyncerHooks::delete(int)');
$metabox = expect_source('src/Admin/MetaBox/ChannelVisibilityMetaBox.php', "/add_action\(\s*'woocommerce_update_product'\s*,\s*\[\s*\\\$this\s*,\s*'handle_submission'\s*\]\s*,\s*(\d+)/", 'Channel visibility field saved on woocommerce_update_product');
$checks++;
if ($metabox !== null && (int) $metabox[1] >= 80) {
    $failures[] = 'Channel visibility field must save before our priority-80 enforcement (found ' . $metabox[1] . ')';
}

// Two-way sync: an allowed product is uploaded through SyncerHooks' own update flow.
expect_source('src/Product/SyncerHooks.php', "/public function update_by_object\(\s*int \\\$product_id\s*,\s*WC_Product \\\$product\s*\)/", 'SyncerHooks::update_by_object(int, WC_Product)');

// Match the two known upload paths by structure, not by version. Keep the
// removal check inside handle_update_products: handle_delete_product also
// schedules DeleteProducts, but cannot remove a newly excluded product on save.
$syncer = 'src/Product/SyncerHooks.php';
expect_method_flow($syncer, 'update_by_object', ['$this->handle_update_products([$product])']);
$queued = preg_match('/\bfunction\s+queue_product_update\s*\(/', gla_source($syncer)) === 1;
$steps = [
    'if ($this->product_helper->is_sync_ready($product)) {',
    $queued ? '$this->queue_product_update($product_id)' : '$products_to_update[] = $product->get_id()',
    '} elseif ($this->product_helper->is_product_synced($product)) {',
    '$products_to_delete[] = $product;',
];
if (!$queued) {
    $steps[] = 'get(UpdateProducts::class)->schedule([$products_to_update])';
}
$steps[] = '$request_entries = $this->batch_helper->generate_delete_request_entries($products_to_delete)';
$steps[] = 'get(DeleteProducts::class)->schedule([BatchProductIDRequestEntry::convert_to_id_map($request_entries)->get()])';
expect_method_flow($syncer, 'handle_update_products', $steps);

if ($queued) {
    // Newer versions flush at shutdown, either directly or via a batch window.
    expect_method_flow($syncer, 'register', ["add_action('shutdown',[\$this,'schedule_queued_updates']"]);
    expect_method_flow($syncer, 'queue_product_update', ['$this->queued_update_ids[$product_id] = $product_id']);
    expect_method_flow($syncer, 'schedule_queued_updates', ['$this->handle_schedule_queued_updates()']);
    expect_method_flow($syncer, 'handle_schedule_queued_updates', [
        'foreach ($this->queued_update_ids as $product_id)',
        '$this->product_helper->is_sync_ready($product)',
        '$product_ids[] = $product_id',
        '$update_products_job = $this->job_repository->get(UpdateProducts::class)',
        '$queued_updates_job = $this->job_repository->get(ProcessQueuedProductUpdates::class)',
        'array_chunk($product_ids,',
        '$queued_updates_job->queue($batch_ids)',
        '$update_products_job->schedule([$batch_ids])',
    ]);
    $batchJob = 'src/Jobs/ProcessQueuedProductUpdates.php';
    expect_method_flow($batchJob, 'queue', ['update_sync_queued_at($product, time())', '$this->schedule_delayed(']);
    expect_method_flow($batchJob, 'process_items', [
        '$ready_ids = $this->product_filter->filter_sync_ready_products($products)->get_product_ids()',
        '$this->update_products_job->schedule([$ready_ids])',
    ]);
}

expect_source('src/Product/ProductHelper.php', "/function get_channel_visibility\(.*?get_visibility\(\s*\\\$this->maybe_swap_for_parent\(\s*\\\$wc_product\s*\)\s*\)/s", 'Variation visibility is read from the parent');

// Every product upload job is wrapped by class and hook name.
foreach (['UpdateAllProducts' => 'update_all_products', 'ResubmitExpiringProducts' => 'resubmit_expiring_products'] as $class => $name) {
    expect_source("src/Jobs/$class.php", "/namespace Automattic\\\\WooCommerce\\\\GoogleListingsAndAds\\\\Jobs;/", "$class namespace");
    expect_source("src/Jobs/$class.php", "/class $class extends AbstractProductSyncerBatchedJob\b/", "$class class");
    expect_source("src/Jobs/$class.php", "/function get_name\(\)\s*:\s*string\s*\{\s*return '$name';/", "Job name $name");
}
expect_source('src/Jobs/AbstractProductSyncerBatchedJob.php', "/abstract class AbstractProductSyncerBatchedJob extends AbstractBatchedActionSchedulerJob\b/", 'Batched product jobs use the batched base job');
expect_source('src/Jobs/AbstractBatchedActionSchedulerJob.php', "/public function init\(\)\s*:\s*void\s*\{[^}]*parent::init\(\);/", 'Batched jobs register the same process hook');

// In Enforce this module replaces the product Channel visibility box.
expect_source('src/Admin/MetaBox/ChannelVisibilityMetaBox.php', "/public const ID\s*=\s*'channel_visibility';/", 'Channel visibility box ID');
expect_source('src/Admin/MetaBox/ChannelVisibilityMetaBox.php', "/function get_screen\(\)\s*:\s*string\s*\{\s*return self::SCREEN_PRODUCT;/", 'Channel visibility box on the product screen');
expect_source('src/Admin/MetaBox/ChannelVisibilityMetaBox.php', "/function get_context\(\)\s*:\s*string\s*\{\s*return self::CONTEXT_SIDE;/", 'Channel visibility box in the side context');
expect_source('src/Admin/MetaBox/MetaBoxInterface.php', "/SCREEN_PRODUCT\s*=\s*'product';.*?CONTEXT_SIDE\s*=\s*'side';/s", 'Meta box screen and context values');
expect_source('src/Admin/MetaBox/MetaBoxInitializer.php', "/add_action\(\s*'add_meta_boxes'\s*,\s*\[\s*\\\$this\s*,\s*'register_meta_boxes'\s*\]\s*\)/", 'Google meta boxes registered at default priority (ours removes at 100)');
expect_source('src/Admin/Admin.php', "/add_meta_box\(\s*\\\$meta_box->get_id\(\)/", 'Meta box registered under its own ID');
expect_source('src/Admin/MetaBox/ChannelVisibilityMetaBox.php', "/!\s*isset\(\s*\\\$_POST\[\s*\\\$field_id\s*\]\s*\)/", 'Visibility is only saved when its field is posted');
expect_source('js/build/channel-visibility-meta-box.js', "/querySelector\(\s*[\"']#gla-channel-visibility-box[\"']\s*\)\s*;?\s*if\s*\(\s*!\s*[\w$]+\s*\)\s*return/", 'Channel visibility script exits when its box is removed');

// In Enforce this module refuses the Product Feed bulk visibility edit.
expect_source('src/API/Site/Controllers/BaseController.php', "/function get_namespace\(\)\s*:\s*string\s*\{\s*return \"wc\/\{\\\$this->get_slug\(\)\}\";/", 'Google REST namespace wc/gla');
expect_source('src/API/Site/Controllers/MerchantCenter/ProductVisibilityController.php', "/register_route\(\s*'mc\/product-visibility'\s*,\s*\[\s*\[\s*'methods'\s*=>\s*TransportMethods::EDITABLE/", 'Bulk visibility route mc/product-visibility');
expect_source('src/API/TransportMethods.php', "/const EDITABLE\s*=\s*'POST, PUT, PATCH';/", 'Bulk visibility accepts POST, PUT and PATCH');

// Google's pull proxy: product lists honour _wc_gla_visibility, variations are
// covered by this module's own filters on the same request marker. Google for
// WooCommerce 3.10.0 removed the proxy ("Remove the remaining API Pull code"),
// so these checks apply only to versions that still ship it. Without it, no
// other file may answer gla_syncable requests: a pull path under a new name
// would need the module's variation filters checked again.
$notes = [];
if (is_file($root . '/src/Integration/WPCOMProxy.php')) {
    expect_source('src/Integration/WPCOMProxy.php', "/get_param\(\s*'gla_syncable'\s*\)\s*===\s*'1'/", 'Proxy requests marked gla_syncable=1');
    expect_source('src/Integration/WPCOMProxy.php', "/KEY_VISIBILITY\s*=\s*'_wc_gla_visibility';/", 'Proxy filters on _wc_gla_visibility');
    expect_source('src/Integration/WPCOMProxy.php', "/'woocommerce_rest_' \. \\\$object_type \. '_object_query'/", 'Proxy uses the WooCommerce REST object query filters');
} else {
    $checks++;
    $files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root . '/src', FilesystemIterator::SKIP_DOTS));
    foreach ($files as $file) {
        if ($file->getExtension() === 'php' && strpos((string) file_get_contents($file->getPathname()), 'gla_syncable') !== false) {
            $failures[] = 'gla_syncable is handled outside the removed WPCOM proxy (' . substr($file->getPathname(), strlen($root) + 1) . '): check the module\'s proxy variation filters';
        }
    }
    $notes[] = 'WPCOM pull proxy not shipped (removed in 3.10.0); proxy checks skipped, no other gla_syncable handler found';
}

if ($failures) {
    fwrite(STDERR, "Google for WooCommerce contract FAILED:\n - " . implode("\n - ", $failures) . "\n");
    exit(1);
}
foreach ($notes as $note) {
    echo "Note: $note.\n";
}
echo 'Google for WooCommerce ' . ($version[1] ?? '?') . " contract: $checks checks passed.\n";
