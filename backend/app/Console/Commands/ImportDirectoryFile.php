<?php

namespace App\Console\Commands;

use App\Models\Business;
use Illuminate\Console\Command;

class ImportDirectoryFile extends Command
{
    protected $signature = 'directory:import-file {path : JSON file exported from a TruthHubBD public directory} {--apply : Save the listings; otherwise dry run}';
    protected $description = 'Restore unclaimed, source-attributed directory listings from a saved export, without network access, owners or reviews';

    private const FIELDS = ['slug', 'name', 'bengali_name', 'category', 'description', 'location', 'phone', 'website', 'facebook_url', 'presence', 'operating_status', 'source_ref', 'source_url', 'source_fetched_at', 'latitude', 'longitude'];

    public function handle(): int
    {
        $path = $this->argument('path');
        $rows = is_file($path) ? json_decode(file_get_contents($path), true) : null;
        $rows = $rows['data'] ?? $rows;
        if (!is_array($rows)) {
            $this->error('The file is missing or is not a directory export.');
            return self::FAILURE;
        }

        $known = Business::whereNotNull('source_ref')->pluck('source_ref')->flip();
        $slugs = Business::pluck('slug')->flip();
        $created = $skipped = 0;
        foreach ($rows as $row) {
            // Only source-backed facts are restored. Anything without a source is not a directory fact.
            $ref = $row['source_ref'] ?? null;
            if (!$ref || empty($row['name']) || empty($row['slug']) || isset($known[$ref]) || isset($slugs[$row['slug']])) {
                $skipped++;
                continue;
            }
            if ($this->option('apply')) {
                $facts = array_filter(array_intersect_key($row, array_flip(self::FIELDS)), fn ($value) => $value !== null);
                // Only the licensed photos shipped with the site, never a remote or uploaded path.
                if (preg_match('~\A/directory-media/[a-z0-9-]+\.jpg\z~', $row['image'] ?? '')) $facts['image'] = $row['image'];
                Business::create($facts + ['category' => 'Businesses & Services', 'color' => '#0f766e', 'status' => 'approved', 'verified' => false, 'rating' => 0, 'review_count' => 0]);
            }
            $known[$ref] = $slugs[$row['slug']] = true;
            $created++;
        }
        $this->info(($this->option('apply') ? 'Imported ' : 'Would import ').$created.' listings; skipped '.$skipped.'. Existing listings were not changed.');
        return self::SUCCESS;
    }
}
