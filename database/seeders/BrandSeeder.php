<?php

namespace Database\Seeders;

use App\Models\Brand;
use App\Models\CarModel;
use Exception;
use GuzzleHttp\Client;
use GuzzleHttp\Exception\RequestException;
use Illuminate\Database\QueryException;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use SimpleXMLElement;

class BrandSeeder extends Seeder
{
    private Client $client;
    private array $headers;
    private ?string $serviceUrl; // Nullable in case env var is missing

    public function __construct()
    {
        $this->client = new Client([
            'timeout' => 30, // Set a timeout for Guzzle requests
        ]);
        $this->headers = [
            'Accept' => 'application/xml',
            'Accept-Language' => 'en',
            // Add Authorization header here if needed by mobile.de API
            // 'Authorization' => 'Basic ' . base64_encode('YOUR_USERNAME:YOUR_PASSWORD'),
        ];
        $this->serviceUrl = getenv('SERVICE_API_URL') ?: null;
    }

    /**
     * Fetches XML from a given URL and returns a SimpleXMLElement object or null on failure.
     */
    private function fetchAndParseXml(string $url): ?SimpleXMLElement
    {
        try {
            // $this->command->info("Fetching: {$url}"); // Optional: keep if you want to see URLs
            $response = $this->client->request('GET', $url, ['headers' => $this->headers]);
            $xmlString = $response->getBody()->getContents();

            // Save the raw XML if you want to inspect it, e.g., for a specific failing model
            // file_put_contents(storage_path('logs/last_api_response_'.md5($url).'.xml'), $xmlString);

            libxml_use_internal_errors(true);
            libxml_clear_errors();

            $xmlObject = simplexml_load_string($xmlString);

            if ($xmlObject === false) {
                $this->command->error("Failed to parse XML from Guzzle response (URL: {$url})");
                $errors = libxml_get_errors();
                if (!empty($errors)) {
                    foreach ($errors as $error) {
                        $this->command->error(sprintf(
                            "  LibXML Error (URL: %s): Line %d, Col %d, Code %d: %s",
                            $url,
                            $error->line,
                            $error->column,
                            $error->code,
                            trim($error->message)
                        ));
                    }
                }
                libxml_clear_errors();
                libxml_use_internal_errors(false);
                return null;
            }

            libxml_clear_errors();
            libxml_use_internal_errors(false);
            return $xmlObject;
        } catch (RequestException $e) {
            $this->command->error("Guzzle Request Error for {$url}: " . $e->getMessage());
            if ($e->hasResponse()) {
                $this->command->error("  Response Status Code: " . $e->getResponse()->getStatusCode());
                // Avoid dumping full body in normal operation unless specifically debugging
                // $this->command->error("  Response Body: " . $e->getResponse()->getBody()->getContents());
            }
            return null;
        } catch (Exception $e) { // Catch any other unexpected errors during fetch/parse
            $this->command->error("Unexpected error during fetch/parse for {$url}: " . $e->getMessage());
            return null;
        }
    }

    /**
     * Extracts items (brands or models) from a SimpleXMLElement object.
     */
    private function extractItemsFromXmlObject(?SimpleXMLElement $xmlObject): array
    {
        if ($xmlObject === null) {
            // This case should ideally be caught before calling this function,
            // but it's a good safeguard.
            $this->command->warn("extractItemsFromXmlObject received a NULL xmlObject.");
            return [];
        }
        // No need to check 'if (!$xmlObject)' due to the boolean conversion issue we found.
        // We rely on $xmlObject being non-null and an instance of SimpleXMLElement.

        $items = [];
        $namespaces = $xmlObject->getNamespaces(true);

        if (empty($namespaces) || !isset($namespaces['reference'])) {
            $this->command->warn("Expected 'reference' namespace not found in XML object. Cannot extract items.");
            // $this->command->line("Problematic XML (first 500 chars): " . substr($xmlObject->asXML(), 0, 500));
            return [];
        }

        $resourceNamespaceAvailable = isset($namespaces['resource']);

        foreach ($xmlObject->children($namespaces['reference']) as $itemNodeName => $item) {
            if ($itemNodeName !== 'item' || !$item instanceof SimpleXMLElement) {
                // Log if unexpected node type or name appears
                // $this->command->warn("Skipping unexpected node '{$itemNodeName}' in reference namespace.");
                continue;
            }

            $keyAttribute = (string) $item->attributes()->key;
            $urlAttribute = (string) $item->attributes()->url;
            $description = "N/A";

            if ($resourceNamespaceAvailable) {
                $localDescNode = $item->children($namespaces['resource'])->{'local-description'};
                if ($localDescNode && count($localDescNode) > 0) { // Check node exists
                    $description = (string) $localDescNode;
                }
            }

            $items[] = [
                'api_key' => $keyAttribute,
                'name' => $description,
                'api_url' => $urlAttribute,
            ];
        }
        return $items;
    }

    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        if (app()->environment('testing')) {
            $this->command->info("Running in TESTING environment. Seeding with predefined data.");
            $this->seedFakeDataForTesting();
            return;
        }

        if (!$this->serviceUrl) {
            $this->command->error("Error: SERVICE_API_URL environment variable is not set. Seeding cannot proceed.");
            return;
        }

        $this->command->info("Starting mobile.de data fetching from: {$this->serviceUrl}");

        // 1. Fetch and parse brands XML
        $brandsUrl = sprintf('%s/classes/Car/makes', $this->serviceUrl);
        $brandsSimpleXmlObject = $this->fetchAndParseXml($brandsUrl);

        if ($brandsSimpleXmlObject === null) {
            $this->command->error("Failed to fetch or parse brands data. Aborting seeder.");
            return;
        }

        $brandsData = $this->extractItemsFromXmlObject($brandsSimpleXmlObject);

        if (empty($brandsData)) {
            $this->command->error("No brand items extracted from the parsed XML. XML might be empty or structure not matched. Aborting.");
            return;
        }

        $this->command->info(count($brandsData) . " brands found. Fetching models...");
        $allMakesAndModelsData = [];
        $brandCount = 0;
        $totalBrands = count($brandsData);

        foreach ($brandsData as $brand) {
            $brandCount++;
            $this->command->line("Processing brand {$brandCount}/{$totalBrands}: {$brand['name']} (API Key: {$brand['api_key']})");

            // Some "brands" from the API might not have models (e.g., "Other make")
            // or the URL might be malformed.
            if (empty($brand['api_url'])) {
                $this->command->warn("Skipping models for {$brand['name']} due to missing API URL.");
                $modelsForThisBrand = [];
            } else {
                $modelsApiUrl = $brand['api_url'] . '/models';
                $modelsSimpleXmlObject = $this->fetchAndParseXml($modelsApiUrl);

                if ($modelsSimpleXmlObject === null) {
                    $this->command->warn("Failed to fetch or parse models for brand {$brand['name']}. Skipping models for this brand.");
                    $modelsForThisBrand = [];
                } else {
                    $modelsForThisBrand = $this->extractItemsFromXmlObject($modelsSimpleXmlObject);
                    if (empty($modelsForThisBrand)) {
                        $this->command->warn("No models extracted for {$brand['name']} (API returned parsable XML but no model items).");
                    } else {
                        $this->command->info("  " . count($modelsForThisBrand) . " models found for {$brand['name']}.");
                    }
                }
            }

            $allMakesAndModelsData[] = [
                'brand_api_key' => $brand['api_key'],
                'brand_name' => $brand['name'],
                'brand_api_url' => $brand['api_url'],
                'models' => $modelsForThisBrand,
            ];

            usleep(100000); // 100ms delay to be polite to the API
        }

        $this->command->info("Finished fetching all data from mobile.de.");

        // Optionally save the full data structure to a JSON file for inspection
        // file_put_contents(storage_path('logs/all_mobile_de_data_'.date('YmdHis').'.json'), json_encode($allMakesAndModelsData, JSON_PRETTY_PRINT));
        // $this->command->info("Full data saved to a JSON log file.");

        $this->seedToDatabase($allMakesAndModelsData);
    }

    private function seedToDatabase(array $allMakesAndModelsData): void
    {
        if (empty($allMakesAndModelsData)) {
            $this->command->warn("No data to seed to database.");
            return;
        }

        $this->command->info("Starting database seeding...");

        // Perform TRUNCATE operations OUTSIDE the main data insertion transaction
        $this->command->info("Truncating tables...");
        DB::statement('SET FOREIGN_KEY_CHECKS=0;');
        Brand::query()->truncate();
        CarModel::query()->truncate();
        DB::statement('SET FOREIGN_KEY_CHECKS=1;');
        $this->command->info("Tables truncated.");

        try {
            DB::transaction(function () use ($allMakesAndModelsData) {
                $totalMakes = count($allMakesAndModelsData);
                $makeCounter = 0;

                foreach ($allMakesAndModelsData as $makeData) {
                    $makeCounter++;
                    $currentBrandNameForLog = $makeData['brand_name'] ?? 'Unknown Brand'; // For logging
                    $this->command->info("Seeding make {$makeCounter}/{$totalMakes}: {$currentBrandNameForLog}");

                    try {
                        $createdBrand = Brand::create([
                            'name' => $makeData['brand_name'],
                        ]);

                        if (!empty($makeData['models'])) {
                            $modelsToInsert = [];
                            $processedSlugsThisBrand = [];

                            foreach ($makeData['models'] as $modelData) {
                                $currentModelNameForLog = $modelData['name'] ?? 'Unknown Model';
                                $baseSlug = Str::slug($modelData['name'] ?? 'unknown-model'); // Handle null model name
                                if (empty($baseSlug)) $baseSlug = 'model-' . Str::random(5); // Ensure non-empty base slug

                                $slug = $baseSlug;
                                $counter = 1;
                                while (in_array($slug, $processedSlugsThisBrand)) {
                                    $slug = $baseSlug . '-' . $counter++;
                                }
                                $processedSlugsThisBrand[] = $slug;

                                $modelsToInsert[] = [
                                    'brand_id' => $createdBrand->id,
                                    'name' => $modelData['name'],
                                    'slug' => $slug,
                                    'created_at' => now(),
                                    'updated_at' => now(),
                                ];
                            }
                            if (!empty($modelsToInsert)) {
                                CarModel::insert($modelsToInsert);
                                $this->command->info("  Seeded " . count($modelsToInsert) . " models for {$createdBrand->name}");
                            }
                        }
                    } catch (QueryException $qe) { // Catch database query exceptions specifically
                        $this->command->error("DATABASE QUERY EXCEPTION for brand '{$currentBrandNameForLog}': " . $qe->getMessage());
                        // Log the SQL and bindings if available
                        $this->command->error("    SQL: " . $qe->getSql());
                        $this->command->error("    Bindings: " . implode(", ", $qe->getBindings()));
                        $this->command->error("    PDO Error Info: " . print_r($qe->errorInfo, true)); // Very important
                        throw $qe; // Re-throw to trigger rollback
                    } catch (Exception $e) { // Catch other general exceptions
                        $this->command->error("GENERAL EXCEPTION for brand '{$currentBrandNameForLog}': " . $e->getMessage());
                        $this->command->error("    Exception Type: " . get_class($e));
                        $this->command->error("    Trace: \n" . $e->getTraceAsString()); // Full trace for other exceptions
                        throw $e; // Re-throw to trigger rollback
                    }
                }
            }, 2); // The '2' here means retry the transaction 2 times if a deadlock occurs (optional, but can help)

            $this->command->info("Database seeding completed successfully!");
        } catch (Exception $e) {
            $this->command->error("FINAL Seeding Error: Transaction was rolled back or failed to complete.");
            $this->command->error("  Final Exception Type: " . get_class($e));
            $this->command->error("  Final Exception Message: " . $e->getMessage());
            // Check if it's the "no active transaction" error specifically
            if (str_contains(strtolower($e->getMessage()), 'no active transaction')) {
                $this->command->warn("  This 'no active transaction' error likely means a previous, more specific database error (logged above) invalidated the transaction state.");
            } else if ($e->getPrevious()) {
                $this->command->error("  Previous Exception: " . $e->getPrevious()->getMessage());
            }
            // If you want the artisan command to exit with an error status:
            // throw new \RuntimeException("Seeding failed, see logs for details.", 0, $e);
        }
    }

    private function seedFakeDataForTesting(): void
    {
        // Clear tables first
        DB::statement('SET FOREIGN_KEY_CHECKS=0;');
        Brand::query()->truncate();
        CarModel::query()->truncate();
        DB::statement('SET FOREIGN_KEY_CHECKS=1;');

        $brandA = Brand::create(['name' => 'TestBrandA', 'api_key' => 'TESTA']);
        CarModel::create(['brand_id' => $brandA->id, 'name' => 'TestModelA1', 'slug' => 'testmodela1']);
        CarModel::create(['brand_id' => $brandA->id, 'name' => 'TestModelA2', 'slug' => 'testmodela2']);

        $brandB = Brand::create(['name' => 'TestBrandB', 'api_key' => 'TESTB']);
        CarModel::create(['brand_id' => $brandB->id, 'name' => 'TestModelB1', 'slug' => 'testmodelb1']);

        $this->command->info("Seeded fake data for testing.");
    }
}
