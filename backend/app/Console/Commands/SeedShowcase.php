<?php

namespace App\Console\Commands;

use App\Models\Business;
use App\Models\Review;
use App\Models\ScamCase;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Demonstration content for screenshots and videos. Every organization, review and case is
 * fictional and flagged is_demo, so the site labels it and leaves it out of national totals.
 */
class SeedShowcase extends Command
{
    protected $signature = 'sample:showcase {--apply : Create the demo accounts and content} {--remove : Delete the demo accounts and content again}';
    protected $description = 'Create labelled demo members, conversations, cases and alerts on fictional organizations';

    private const MEMBERS = ['nusrat' => 'Nusrat Jahan', 'tanvir' => 'Tanvir Ahmed', 'sadia' => 'Sadia Rahman', 'imran' => 'Imran Hossain', 'farhana' => 'Farhana Akter', 'owner' => 'Rakib Hasan'];

    private const ORGANIZATIONS = [
        ['Shapla Corner Mart', 'শাপলা কর্নার মার্ট', 'Products', 'Dhanmondi, Dhaka, Dhaka', 'Neighbourhood grocery and household store with home delivery.'],
        ['Meghna Parcel Point', 'মেঘনা পার্সেল পয়েন্ট', 'Courier & Digital Services', 'Agrabad, Chattogram', 'Parcel pickup and cash-on-delivery desk for small sellers.'],
        ['Padma Family Clinic', 'পদ্মা ফ্যামিলি ক্লিনিক', 'Hospitals & Clinics', 'Boalia, Rajshahi', 'General consultations, vaccination and basic diagnostics.'],
        ['Surma Learning House', 'সুরমা লার্নিং হাউস', 'Universities & Education', 'Zindabazar, Sylhet', 'Evening courses in English, accounting and computer skills.'],
        ['Rupsha Gadget Care', 'রূপসা গ্যাজেট কেয়ার', 'Businesses & Services', 'Sonadanga, Khulna', 'Phone and laptop repair with written estimates.'],
        ['Kirtonkhola Furniture', 'কীর্তনখোলা ফার্নিচার', 'Products', 'Band Road, Barishal', 'Made-to-order wooden furniture.'],
    ];

    /** organization, author, rating, title, body, then [commenter, comment] pairs */
    private const REVIEWS = [
        [0, 'nusrat', 5, 'Delivery arrived before iftar', 'Ordered at four and everything was at my door before sunset. The rider called first and the bill matched the app.', [['tanvir', 'Same here. Did they charge for delivery?'], ['nusrat', 'Free above 500 taka, it was written on the receipt.']]],
        [0, 'imran', 3, 'Good prices, slow weekend queue', 'Vegetables are fresh and cheaper than the main road, but on Friday only one counter was open.', [['owner', 'Thank you for telling us. We open a second counter on Fridays from this week.']]],
        [1, 'sadia', 2, 'Parcel sat for six days', 'Tracking said out for delivery for three days. Nobody answered the hotline until I visited the office.', [['farhana', 'Ask for the hub receipt number, that helped me.'], ['sadia', 'That worked. They found it the same afternoon.']]],
        [1, 'tanvir', 4, 'COD settlement was on time', 'I run a small page and got my money in two days, with a clear fee breakdown.', []],
        [2, 'farhana', 5, 'The doctor explained everything', 'No rush and no unnecessary tests. The fee was written at the front desk.', [['nusrat', 'How long was the wait?'], ['farhana', 'About 25 minutes without an appointment.']]],
        [2, 'imran', 4, 'Clean and organised', 'The vaccination card was updated on the spot. Parking is difficult after five.', []],
        [3, 'tanvir', 5, 'Full fee list before admission', 'They gave a printed list with the exam fee included. No surprise cost until the last class.', [['sadia', 'Do they have a weekend batch?'], ['tanvir', 'Yes, Friday morning.']]],
        [3, 'nusrat', 3, 'Good teacher, crowded room', 'Lessons are practical, but twenty-five students shared twelve computers.', []],
        [4, 'sadia', 5, 'Showed me the old part', 'The screen was changed in an hour, and they returned the broken one with a three-month written warranty.', [['imran', 'A written warranty is rare. Good to know!']]],
        [4, 'farhana', 4, 'Estimate matched the final bill', 'A laptop fan repair cost exactly what they quoted.', []],
        [5, 'imran', 2, 'Two weeks late', 'The table is solid, but it came two weeks after the promised date and I had to call every time.', [['tanvir', 'Did they give any discount for the delay?'], ['imran', 'After I asked, yes.']]],
        [5, 'nusrat', 4, 'Strong finish, fair price', 'The bookshelf was delivered and fitted on the same day.', []],
    ];

    /** organization, reporter, status, type, title, summary, amount, alert */
    private const CASES = [
        [1, 'sadia', 'published', 'non_delivery', 'Advance paid, parcel never dispatched', 'An advance was paid for an express parcel. The tracking number was never activated and the desk stopped replying.', 1850, true],
        [5, 'imran', 'disputed', 'misleading_offer', 'Wood type different from the order', 'The order form says segun wood. The delivered table appears to be a different wood.', 14500, false],
        [4, 'tanvir', 'resolved', 'payment', 'Charged twice for one repair', 'Mobile payment was deducted twice for the same repair. The second payment has since been returned.', 2200, false],
        [0, 'farhana', 'published', 'impersonation', 'Fake page using the shop name', 'A social media page copies the shop name and asks for advance payment to a personal number.', 3000, true],
    ];

    public function handle(): int
    {
        if ($this->option('remove')) return $this->remove();
        $this->line(count(self::MEMBERS).' demo members, '.count(self::ORGANIZATIONS).' fictional organizations, '.count(self::REVIEWS).' reviews, '.count(self::CASES).' cases. All flagged as demo.');
        if (!$this->option('apply')) {
            $this->info('Dry run: nothing written. Use --apply to create them.');
            return self::SUCCESS;
        }
        if (!app()->environment(['local', 'testing']) && !config('trust.allow_demo_content')) {
            $this->error('Set ALLOW_DEMO_CONTENT=true to show labelled demo content on this server. Nothing written.');
            return self::FAILURE;
        }
        if (Business::where('slug', 'like', 'demo-showcase-%')->exists()) {
            $this->info('The showcase already exists. Nothing written.');
            return self::SUCCESS;
        }

        $password = Str::password(16, symbols: false);
        DB::transaction(function () use ($password): void {
            $members = collect(self::MEMBERS)->map(fn ($name, $key) => User::forceCreate([
                'name' => $name, 'email' => $key.'.demo@example.test', 'password' => $password,
                'role' => $key === 'owner' ? 'business' : 'user', 'email_verified_at' => now(),
            ]));

            $organizations = collect(self::ORGANIZATIONS)->map(fn ($o, $i) => Business::create([
                'slug' => 'demo-showcase-'.Str::slug($o[0]), 'name' => $o[0], 'bengali_name' => $o[1], 'category' => $o[2], 'location' => $o[3],
                'description' => $o[4].' This is a fictional demonstration listing.', 'is_demo' => true, 'status' => 'approved', 'presence' => 'physical',
                'user_id' => $i === 0 ? $members['owner']->id : null, 'verified' => $i === 0, 'color' => '#0f766e', 'rating' => 0, 'review_count' => 0,
            ]));

            foreach (self::REVIEWS as $index => [$o, $author, $rating, $title, $body, $comments]) {
                $when = now()->subHours(5 + $index * 19);
                $review = Review::create([
                    'business_id' => $organizations[$o]->id, 'user_id' => $members[$author]->id, 'author' => $members[$author]->name,
                    'initials' => Str::upper(Str::substr($members[$author]->name, 0, 2)), 'rating' => $rating, 'title' => $title, 'body' => $body,
                    'date' => $when->toDateString(), 'experience_date' => $when->copy()->subDays(2)->toDateString(), 'is_demo' => true, 'status' => 'published',
                    'verified_experience' => false, 'relationship_disclosure' => 'none', 'disclaimer' => 'Fictional demonstration review', 'location' => $organizations[$o]->location,
                ]);
                $review->forceFill(['created_at' => $when, 'updated_at' => $when])->save();

                $parent = null;
                foreach ($comments as $n => [$who, $text]) {
                    $at = $when->copy()->addMinutes(40 * ($n + 1));
                    $id = DB::table('review_comments')->insertGetId(['review_id' => $review->id, 'user_id' => $members[$who]->id, 'parent_id' => $parent, 'body' => $text, 'status' => 'published', 'created_at' => $at, 'updated_at' => $at]);
                    $parent ??= $id;
                    if ($who !== $author) $this->notify($members[$author]->id, 'review_comment', 'New comment on your review', $members[$who]->name.' joined the conversation on your review.', '/reviews/'.$review->id, $at);
                }

                $voters = $members->except([$author, 'owner'])->take(1 + $index % 4);
                foreach ($voters as $voter) DB::table('review_reactions')->insert(['review_id' => $review->id, 'user_id' => $voter->id, 'type' => 'helpful', 'created_at' => $when, 'updated_at' => $when]);
                $review->update(['helpful_count' => $voters->count()]);
            }
            foreach ($organizations as $organization) {
                $published = $organization->reviews()->where('status', 'published');
                $organization->update(['rating' => round($published->avg('rating'), 1), 'review_count' => $published->count()]);
            }

            foreach (self::CASES as $index => [$o, $reporter, $status, $type, $title, $summary, $amount, $alert]) {
                $when = now()->subHours(8 + $index * 26);
                $code = 'DEMO-'.now()->format('Y').'-'.(201 + $index);
                $case = ScamCase::create([
                    'case_code' => $code, 'business_id' => $organizations[$o]->id, 'reporter_user_id' => $members[$reporter]->id, 'is_demo' => true,
                    'title' => $title, 'summary' => $summary, 'public_summary' => $summary, 'status' => $status, 'incident_type' => $type,
                    'incident_date' => $when->copy()->subDays(3)->toDateString(), 'amount' => $amount, 'published_at' => $when, 'decision_rationale' => 'Fictional demonstration case.',
                    'admin_reviewed_at' => $alert ? $when : null, 'alert_enabled' => $alert,
                    'resolved_at' => $status === 'resolved' ? $when->copy()->addDay() : null,
                    'resolution_note' => $status === 'resolved' ? 'The duplicate payment was returned and the reporter confirmed it.' : null,
                    'subject_response' => $status === 'disputed' ? 'We are checking the order form with the workshop and have offered an inspection visit.' : null,
                ]);
                $case->forceFill(['created_at' => $when])->save();
                DB::table('scam_case_events')->insert(['scam_case_id' => $case->id, 'status' => $status, 'summary' => 'Demonstration case published.', 'is_public' => true, 'created_at' => $when]);
                if ($alert) foreach ($members as $member) $this->notify($member->id, 'announcement', 'Demo alert: '.$title, $summary, '/scam-alerts/'.$code, $when);
            }
        });

        $this->info('Showcase created.');
        $this->table(['Member', 'Email'], collect(self::MEMBERS)->map(fn ($name, $key) => [$name, $key.'.demo@example.test'])->values()->all());
        $this->warn('Password for all demo members (shown once): '.$password);
        return self::SUCCESS;
    }

    /** Deletes only what this command created. Stops if a real member has added something to it. */
    private function remove(): int
    {
        $members = User::where('email', 'like', '%.demo@example.test')->pluck('id');
        $organizations = Business::where('slug', 'like', 'demo-showcase-%')->where('is_demo', true)->pluck('id');
        $real = Review::whereIn('business_id', $organizations)->whereNotIn('user_id', $members)->count()
            + ScamCase::whereIn('business_id', $organizations)->whereNotIn('reporter_user_id', $members)->count()
            + Review::whereIn('user_id', $members)->whereNotIn('business_id', $organizations)->count();
        if ($real) {
            $this->error($real.' records mix demo and real content. Nothing was deleted; review them first.');
            return self::FAILURE;
        }
        DB::transaction(function () use ($members, $organizations): void {
            $reviews = Review::whereIn('business_id', $organizations)->pluck('id');
            $cases = ScamCase::whereIn('business_id', $organizations)->pluck('id');
            DB::table('review_comments')->whereIn('review_id', $reviews)->whereNotNull('parent_id')->delete();
            DB::table('review_comments')->whereIn('review_id', $reviews)->delete();
            DB::table('review_reactions')->whereIn('review_id', $reviews)->delete();
            DB::table('scam_case_events')->whereIn('scam_case_id', $cases)->delete();
            DB::table('notifications')->whereIn('user_id', $members)->delete();
            ScamCase::whereIn('id', $cases)->delete();
            Review::whereIn('id', $reviews)->delete();
            Business::whereIn('id', $organizations)->delete();
            User::whereIn('id', $members)->delete();
        });
        $this->info('Removed '.$members->count().' demo members and '.$organizations->count().' fictional organizations with their reviews and cases.');
        return self::SUCCESS;
    }

    private function notify(int $userId, string $type, string $title, string $body, string $url, $when): void
    {
        DB::table('notifications')->insert(['user_id' => $userId, 'type' => $type, 'title' => $title, 'body' => $body, 'url' => $url, 'created_at' => $when, 'updated_at' => $when]);
    }
}
