<?php

namespace App\Console\Commands;

use App\Models\Advertisement;
use App\Models\Business;
use App\Models\Review;
use App\Models\ScamCase;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Demonstration content for screenshots and videos. Every organization, review and case is
 * fictional, flagged is_demo (so it stays out of national totals) and shown with a picture stamped SAMPLE, NOT REAL.
 */
class SeedShowcase extends Command
{
    protected $signature = 'sample:showcase {--apply : Create the demo accounts and content} {--remove : Delete the demo accounts and content again}';
    protected $description = 'Create labelled demo members, conversations, cases and alerts on fictional organizations';

    private const MEMBERS = ['nusrat' => 'Nusrat Jahan', 'tanvir' => 'Tanvir Ahmed', 'sadia' => 'Sadia Rahman', 'imran' => 'Imran Hossain', 'farhana' => 'Farhana Akter', 'mahmud' => 'Mahmudul Islam', 'riya' => 'Riya Das', 'owner' => 'Rakib Hasan'];

    private const ORGANIZATIONS = [
        ['Shapla Corner Mart', 'শাপলা কর্নার মার্ট', 'Products', 'Dhanmondi, Dhaka, Dhaka', 'Neighbourhood grocery and household store with home delivery.'],
        ['Meghna Parcel Point', 'মেঘনা পার্সেল পয়েন্ট', 'Courier & Digital Services', 'Agrabad, Chattogram', 'Parcel pickup and cash-on-delivery desk for small sellers.'],
        ['Padma Family Clinic', 'পদ্মা ফ্যামিলি ক্লিনিক', 'Hospitals & Clinics', 'Boalia, Rajshahi', 'General consultations, vaccination and basic diagnostics.'],
        ['Surma Learning House', 'সুরমা লার্নিং হাউস', 'Universities & Education', 'Zindabazar, Sylhet', 'Evening courses in English, accounting and computer skills.'],
        ['Rupsha Gadget Care', 'রূপসা গ্যাজেট কেয়ার', 'Businesses & Services', 'Sonadanga, Khulna', 'Phone and laptop repair with written estimates.'],
        ['Kirtonkhola Furniture', 'কীর্তনখোলা ফার্নিচার', 'Products', 'Band Road, Barishal', 'Made-to-order wooden furniture.'],
        ['Jamuna Bhojon Ghor', 'যমুনা ভোজন ঘর', 'Businesses & Services', 'Mirpur, Dhaka', 'Home-style Bangla meals, lunch boxes and small event catering.'],
        ['Teesta Boutique', 'তিস্তা বুটিক', 'Products', 'Station Road, Rangpur', 'Handloom dresses and sarees, in the shop and online.'],
        ['Karnaphuli Travels', 'কর্ণফুলী ট্রাভেলস', 'Businesses & Services', 'GEC Circle, Chattogram', 'Bus, air and hotel booking with a printed cancellation policy.'],
        ['Brahmaputra Dental Care', 'ব্রহ্মপুত্র ডেন্টাল', 'Doctors & Professionals', 'Charpara, Mymensingh', 'Check-ups, scaling and fillings by appointment.'],
        ['Monpura Nodi Resort', 'মনপুরা নদী রিসোর্ট', 'Businesses & Services', 'Bhola, Barishal', 'Riverside cottages for families and small groups.'],
        ['Halda Electronics', 'হালদা ইলেকট্রনিক্স', 'Products', 'Kandirpar, Chattogram', 'Televisions, fridges and washing machines with home installation.'],
    ];

    /** Drawings in public/demo-media, in the same order as the organizations. */
    private const IMAGES = ['shapla', 'meghna', 'padma', 'surma', 'rupsha', 'kirtonkhola', 'jamuna', 'teesta', 'karnaphuli', 'brahmaputra', 'monpura', 'halda'];

    /** Drawing and what it shows, one for every review and case in order. Each file is stamped SAMPLE, NOT REAL. */
    private const REVIEW_IMAGES = [['bag', 'delivered grocery bag'], ['bill', 'shop bill'], ['box', 'parcel with its label'], ['payment', 'payment on a phone'], ['notes', 'doctor\'s notes'], ['card', 'vaccination card'], ['class', 'classroom board'], ['class', 'classroom'], ['repair', 'repaired laptop'], ['bill', 'repair bill'], ['table', 'wooden table'], ['table', 'finished furniture'], ['meal', 'plate of rice and curry'], ['bill', 'printed bill'], ['dress', 'dress in gift paper'], ['dress', 'exchanged dress'], ['bill', 'printed booking receipt'], ['ticket', 'bus ticket'], ['tooth', 'tooth and a mirror'], ['tooth', 'dental check-up'], ['river', 'riverside cottage'], ['river', 'cottage by the river'], ['appliance', 'new fridge'], ['appliance', 'washing machine']];
    private const CASE_IMAGES = [['box', 'undelivered parcel'], ['table', 'delivered table'], ['payment', 'double payment'], ['ticket', 'unissued bus ticket'], ['poster', 'sale poster and bill'], ['page', 'copied shop page'], ['page', 'fake shop page']];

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
        [6, 'mahmud', 5, 'Tastes like home cooking', 'The beef tehari and daal were fresh at two in the afternoon. The lunch box came sealed, with the time written on the lid.', [['riya', 'Is it enough for two people?'], ['mahmud', 'One box is generous for one person. Order the family size for two.'], ['nusrat', 'Trying it tomorrow!']]],
        [6, 'sadia', 3, 'Good food, check the bill', 'Two extra drinks were on our bill. The manager removed them straight away, but do read it before paying.', [['imran', 'Good reminder. I never check.']]],
        [7, 'riya', 5, 'Exactly like the photo', 'I ordered a handloom kameez online. The colour and the size matched the page, and it came wrapped with a care note.', [['farhana', 'How many days did it take?'], ['riya', 'Three days to Dhaka.']]],
        [7, 'nusrat', 4, 'Easy exchange', 'The size was wrong, so I sent it back. The exchange was free and took five days.', []],
        [8, 'tanvir', 4, 'Got my refund in writing', 'I cancelled a hotel two days before. They explained the fee from the printed policy and the rest came back within a week.', [['mahmud', 'How much was the fee?'], ['tanvir', 'Ten percent, the same as the paper said.']]],
        [8, 'imran', 2, 'Seat was not what I booked', 'I paid for a window seat and got the last row. They apologised, but there was no price adjustment.', [['sadia', 'Keep the ticket and ask at the office, not on the phone.']]],
        [9, 'farhana', 5, 'Gentle with my daughter', 'She was scared, and the dentist let her hold the mirror first. The price list is on the wall.', [['riya', 'This is so sweet. Do they work on Friday?'], ['farhana', 'Friday afternoon, by appointment.']]],
        [9, 'mahmud', 4, 'On time, clear advice', 'They told me a filling could wait and did not push for more work.', []],
        [10, 'riya', 5, 'Best sunset of the year', 'A clean cottage, a quiet river and very kind staff. Carry cash, because the mobile network is weak.', [['tanvir', 'Is it safe for small children?'], ['riya', 'Yes, there is a fence along the water.']]],
        [10, 'sadia', 3, 'Lovely place, slow kitchen', 'Dinner took ninety minutes. Order before you go for the boat ride.', []],
        [11, 'imran', 4, 'Installed the same evening', 'The fridge arrived in its box and the technician checked the voltage first. They stamped the warranty card in front of me.', [['nusrat', 'Did you pay extra for installation?'], ['imran', 'No, it was included in the price.']]],
        [11, 'mahmud', 2, 'Warranty call took a week', 'The washing machine stopped after a month. It was repaired free, but I had to call four times.', [['riya', 'Thank you for sharing. I was about to buy one.']]],
    ];

    /** organization, reporter, status, type, title, summary, amount, alert */
    private const CASES = [
        [1, 'sadia', 'published', 'non_delivery', 'Advance paid, parcel never dispatched', 'An advance was paid for an express parcel. The tracking number was never activated and the desk stopped replying.', 1850, true],
        [5, 'imran', 'disputed', 'misleading_offer', 'Wood type different from the order', 'The order form says segun wood. The delivered table appears to be a different wood.', 14500, false],
        [4, 'tanvir', 'resolved', 'payment', 'Charged twice for one repair', 'Mobile payment was deducted twice for the same repair. The second payment has since been returned.', 2200, false],
        [8, 'riya', 'published', 'payment', 'Ticket paid by mobile banking, never issued', 'The fare for four bus tickets was sent to a personal number given on the phone. No ticket was issued, and the number is now switched off.', 4800, true],
        [11, 'mahmud', 'resolved', 'misleading_offer', 'Sale price changed at the counter', 'The poster showed one price and the bill showed a higher one. The shop returned the difference after seeing a photo of the poster.', 3500, false],
        [7, 'nusrat', 'published', 'impersonation', 'Copied page selling the same dresses', 'A copied page uses the boutique photos with lower prices and asks for full payment in advance.', 2650, true],
        [0, 'farhana', 'published', 'impersonation', 'Fake page using the shop name', 'A social media page copies the shop name and asks for advance payment to a personal number.', 3000, true],
    ];

    /** organization, sector, title, Bangla title, body, Bangla body, points, Bangla points. Each ad uses the stamped picture of its organization. */
    private const ADS = [
        [3, 'education', 'Learning programme · explore before enrolling', 'শিক্ষা কার্যক্রম · ভর্তির আগে জেনে নিন', 'See the course schedule, fees and support before you enrol.', 'ভর্তির আগে সময়সূচি, ফি ও সহায়তার তথ্য দেখে নিন।',
            ['Compare schedules and the full fee breakdown', 'Ask how learning materials and support are provided', 'Read cancellation and refund terms before deciding'],
            ['সময়সূচি ও ফি-এর পূর্ণ বিবরণ তুলনা করুন', 'শিক্ষা উপকরণ ও সহায়তা কীভাবে পাওয়া যায় জিজ্ঞেস করুন', 'সিদ্ধান্তের আগে বাতিল ও ফেরতের শর্ত পড়ুন']],
        [2, 'healthcare', 'Care information · plan your visit', 'সেবার তথ্য · যাওয়ার আগে পরিকল্পনা করুন', 'Check opening times, appointments and costs before you go.', 'যাওয়ার আগে খোলার সময়, অ্যাপয়েন্টমেন্ট ও খরচ জেনে নিন।',
            ['Confirm opening times and appointment arrangements', 'Ask for a written outline of consultation costs', 'Check relevant practitioner details independently'],
            ['খোলার সময় ও অ্যাপয়েন্টমেন্টের ব্যবস্থা নিশ্চিত করুন', 'পরামর্শের খরচের লিখিত বিবরণ চান', 'সংশ্লিষ্ট পেশাজীবীর তথ্য আলাদাভাবে যাচাই করুন']],
        [0, 'recruitment', 'Career notice · understand the role', 'চাকরির বিজ্ঞপ্তি · কাজের বিবরণ বুঝুন', 'Read the role, the pay and the working hours before you apply.', 'আবেদনের আগে পদ, বেতন ও কাজের সময় পড়ুন।',
            ['Read the role, location and working-time details', 'Request clear pay and contract information', 'Check the employer and any requested fees independently'],
            ['পদ, কাজের স্থান ও সময়ের বিবরণ পড়ুন', 'বেতন ও চুক্তির স্পষ্ট তথ্য চান', 'নিয়োগদাতা ও চাওয়া ফি আলাদাভাবে যাচাই করুন']],
    ];

    public function handle(): int
    {
        if ($this->option('remove')) return $this->remove();
        $this->line(count(self::MEMBERS).' demo members, '.count(self::ORGANIZATIONS).' fictional organizations, '.count(self::REVIEWS).' reviews, '.count(self::CASES).' cases, '.count(self::ADS).' advertisements. All flagged as demo.');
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
                'description' => $o[4], 'image' => '/demo-media/sample-'.self::IMAGES[$i].'.svg', 'is_demo' => true, 'status' => 'approved', 'presence' => 'physical',
                'user_id' => $i === 0 ? $members['owner']->id : null, 'verified' => false, 'color' => '#0f766e', 'rating' => 0, 'review_count' => 0,
            ]));

            foreach (self::REVIEWS as $index => [$o, $author, $rating, $title, $body, $comments]) {
                $when = now()->subHours(5 + $index * 19);
                $review = Review::create([
                    'business_id' => $organizations[$o]->id, 'user_id' => $members[$author]->id, 'author' => $members[$author]->name,
                    'initials' => Str::upper(Str::substr($members[$author]->name, 0, 2)), 'rating' => $rating, 'title' => $title, 'body' => $body,
                    'date' => $when->toDateString(), 'experience_date' => $when->copy()->subDays(2)->toDateString(), 'is_demo' => true, 'status' => 'published',
                    'verified_experience' => false, 'relationship_disclosure' => 'none', 'location' => $organizations[$o]->location,
                    'public_media' => [$this->picture(self::REVIEW_IMAGES[$index])],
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
                $code = 'S-'.now()->format('Y').'-'.(201 + $index);
                $case = ScamCase::create([
                    'case_code' => $code, 'business_id' => $organizations[$o]->id, 'reporter_user_id' => $members[$reporter]->id, 'is_demo' => true,
                    'title' => $title, 'summary' => $summary, 'public_summary' => $summary, 'public_media' => [$this->picture(self::CASE_IMAGES[$index])], 'status' => $status, 'incident_type' => $type,
                    'incident_date' => $when->copy()->subDays(3)->toDateString(), 'amount' => $amount, 'published_at' => $when, 'decision_rationale' => 'Fictional example case.',
                    'admin_reviewed_at' => null, 'alert_enabled' => $alert,
                    'resolved_at' => $status === 'resolved' ? $when->copy()->addDay() : null,
                    'resolution_note' => $status === 'resolved' ? 'The duplicate payment was returned and the reporter confirmed it.' : null,
                    'subject_response' => $status === 'disputed' ? 'We are checking the order form with the workshop and have offered an inspection visit.' : null,
                ]);
                $case->forceFill(['created_at' => $when])->save();
                DB::table('scam_case_events')->insert(['scam_case_id' => $case->id, 'status' => $status, 'summary' => 'Case published.', 'is_public' => true, 'created_at' => $when]);
                if ($alert) foreach ($members as $member) $this->notify($member->id, 'announcement', $title, $summary, '/scam-alerts/'.$code, $when);
            }

            foreach (self::ADS as $index => [$o, $sector, $title, $titleBn, $body, $bodyBn, $points, $pointsBn]) {
                $ad = Advertisement::create([
                    'sample_key' => 'showcase-ad-'.$sector, 'organization_id' => $organizations[$o]->id, 'sector' => $sector, 'title_en' => $title, 'title_bn' => $titleBn,
                    'body_en' => $body, 'body_bn' => $bodyBn, 'bullets_en' => $points, 'bullets_bn' => $pointsBn, 'image_source' => 'creative_image', 'illustration_theme' => $sector,
                    'creative_image_path' => $organizations[$o]->image, 'display_order' => 10 * ($index + 1), 'is_sample' => true, 'status' => 'published',
                    'decision_rationale' => 'Sample advertisement for a fictional organization. No real offer, sponsor or payment.',
                ]);
                DB::table('audit_logs')->insert(['actor_user_id' => null, 'action' => 'advertisement.sample_created', 'auditable_type' => Advertisement::class, 'auditable_id' => $ad->id,
                    'metadata' => json_encode(['is_sample' => true, 'sector' => $sector, 'source' => 'sample:showcase']), 'created_at' => now(), 'updated_at' => now()]);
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
            Advertisement::where('sample_key', 'like', 'showcase-ad-%')->delete();
            ScamCase::whereIn('id', $cases)->delete();
            Review::whereIn('id', $reviews)->delete();
            Business::whereIn('id', $organizations)->delete();
            User::whereIn('id', $members)->delete();
        });
        $this->info('Removed '.$members->count().' demo members and '.$organizations->count().' fictional organizations with their reviews and cases.');
        return self::SUCCESS;
    }

    private function picture(array $image): array
    {
        return ['url' => '/demo-media/sample-'.$image[0].'.svg', 'alt' => 'Sample picture, not real: '.$image[1], 'kind' => 'illustration', 'caption' => 'Sample picture for made-up content.', 'approved_for_public' => true];
    }

    private function notify(int $userId, string $type, string $title, string $body, string $url, $when): void
    {
        DB::table('notifications')->insert(['user_id' => $userId, 'type' => $type, 'title' => $title, 'body' => $body, 'url' => $url, 'created_at' => $when, 'updated_at' => $when]);
    }
}
