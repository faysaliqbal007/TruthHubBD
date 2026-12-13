<?php

namespace App\Console\Commands;

use App\Models\Business;
use Illuminate\Console\Command;

class ImportDirectoryFile extends Command
{
    protected $signature = 'directory:import-file {path : JSON file exported from a TruthHubBD public directory} {--apply : Save the listings; otherwise dry run} {--photos : Also give matching listings without a photo the licensed one from the file}';
    protected $description = 'Restore unclaimed, source-attributed directory listings from a saved export, without network access, owners or reviews';

    private const FIELDS = ['slug', 'name', 'bengali_name', 'category', 'description', 'location', 'phone', 'website', 'facebook_url', 'presence', 'operating_status', 'source_ref', 'source_url', 'source_fetched_at', 'latitude', 'longitude'];

    private const PHOTO = '~\A/directory-media/[a-z0-9-]+\.jpg\z~';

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
        $created = $skipped = $photos = 0;
        foreach ($rows as $row) {
            // Only source-backed facts are restored. Anything without a source is not a directory fact.
            $ref = $row['source_ref'] ?? null;
            if (!$ref || empty($row['name']) || empty($row['slug']) || isset($known[$ref]) || isset($slugs[$row['slug']])) {
                $skipped++;
                if ($this->option('photos') && $this->addPhoto($row)) $photos++;
                continue;
            }
            if ($this->option('apply')) {
                $facts = array_filter(array_intersect_key($row, array_flip(self::FIELDS)), fn ($value) => $value !== null);
                // Only the licensed photos shipped with the site, never a remote or uploaded path.
                if (preg_match(self::PHOTO, $row['image'] ?? '')) $facts['image'] = $row['image'];
                Business::create($facts + ['category' => 'Businesses & Services', 'color' => '#0f766e', 'status' => 'approved', 'verified' => false, 'rating' => 0, 'review_count' => 0]);
            }
            $known[$ref] = $slugs[$row['slug']] = true;
            $created++;
        }
        $this->info(($this->option('apply') ? 'Imported ' : 'Would import ').$created.' listings; skipped '.$skipped.'. '.($this->option('photos') ? '' : 'Existing listings were not changed.'));
        if ($this->option('photos')) $this->info(($this->option('apply') ? 'Added ' : 'Would add ').$photos.' photos to existing listings.');
        return self::SUCCESS;
    }

    /** Adds a credited photo, and an area when none is recorded. Claimed listings and existing photos are left alone. */
    private function addPhoto(array $row): bool
    {
        if (empty($row['slug']) || empty($row['photo_credit']) || !preg_match(self::PHOTO, $row['image'] ?? '')) return false;
        $listing = Business::where('slug', $row['slug'])->whereNull('image')->whereNull('user_id')->first();
        if (!$listing) return false;
        if ($this->option('apply')) {
            $facts = ['image' => $row['image'], 'description' => trim($listing->description.' '.$row['photo_credit'])];
            if (!empty($row['location']) && in_array($listing->location, [null, '', 'Bangladesh'], true)) $facts['location'] = $row['location'];
            $listing->update($facts);
        }
        return true;
    }
}
