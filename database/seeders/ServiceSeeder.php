<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Service;

class ServiceSeeder extends Seeder
{
    public function run(): void
    {
        $this->moveExistingServiceCategories();

        $services = [
            ['category' => 'Nail Services', 'name' => 'Classic Manicure', 'price' => 150],
            ['category' => 'Nail Services', 'name' => 'Classic Pedicure', 'price' => 170],
            ['category' => 'Nail Services', 'name' => 'Gel Manicure', 'price' => 380],
            ['category' => 'Nail Services', 'name' => 'Gel Pedicure', 'price' => 400],
            ['category' => 'Nail Services', 'name' => 'Russian Manicure (Dry Cuticle Care)', 'price' => 400],
            ['category' => 'Nail Services', 'name' => 'BIAB Overlay', 'price' => 500],
            ['category' => 'Nail Services', 'name' => 'Hard Gel Overlay', 'price' => 550],
            ['category' => 'Nail Services', 'name' => 'Soft Gel Extensions', 'price' => 800],
            ['category' => 'Nail Services', 'name' => 'Nail Cleaning - Hands', 'price' => 100],
            ['category' => 'Nail Services', 'name' => 'Nail Cleaning - Feet', 'price' => 120],
            ['category' => 'Nail Services', 'name' => 'Removal Charges', 'price' => 150],
            ['category' => 'Nail Services', 'name' => 'Nail Art and Charms', 'price' => 0],

            ['category' => 'Aesthetic Services', 'name' => 'Botox', 'price' => 180],
            ['category' => 'Aesthetic Services', 'name' => 'Sclerotherapy - Per mL', 'price' => 2000],
            ['category' => 'Aesthetic Services', 'name' => 'Stretchmarks Reduction Treatment - Per 2.5 mL', 'price' => 4000],
            ['category' => 'Aesthetic Services', 'name' => 'Acne, Scar & Keloid Management Treatment - Per mL', 'price' => 250],
            ['category' => 'Aesthetic Services', 'name' => 'Lemon Bottle Per Vial', 'price' => 5000],
            ['category' => 'Aesthetic Services', 'name' => 'Kabelline Per Vial', 'price' => 2500],

            ['category' => 'Aesthetic Services', 'name' => 'Weight Loss Program', 'price' => 0],

            ['category' => 'Skin Booster', 'name' => 'Mesoheal', 'price' => 0],
            ['category' => 'Skin Booster', 'name' => 'Rejuran I', 'price' => 0],
            ['category' => 'Skin Booster', 'name' => 'Rejuran S', 'price' => 0],
            ['category' => 'Skin Booster', 'name' => 'Luhilo', 'price' => 0],
            ['category' => 'Skin Booster', 'name' => 'Profhilo', 'price' => 0],
            ['category' => 'Skin Booster', 'name' => 'PDRN Exosomes', 'price' => 0],

            ['category' => 'Pico Diode Laser Hair Removal', 'name' => 'Pico Diode Laser - Upper Lip - Single Session', 'price' => 600],
            ['category' => 'Pico Diode Laser Hair Removal', 'name' => 'Pico Diode Laser - Beard - Single Session', 'price' => 800],
            ['category' => 'Pico Diode Laser Hair Removal', 'name' => 'Pico Diode Laser - Underarm - Single Session', 'price' => 950],
            ['category' => 'Pico Diode Laser Hair Removal', 'name' => 'Pico Diode Laser - Half Arms - Single Session', 'price' => 800],
            ['category' => 'Pico Diode Laser Hair Removal', 'name' => 'Pico Diode Laser - Full Arms - Single Session', 'price' => 1400],
            ['category' => 'Pico Diode Laser Hair Removal', 'name' => 'Pico Diode Laser - Full Legs - Single Session', 'price' => 2400],
            ['category' => 'Pico Diode Laser Hair Removal', 'name' => 'Pico Diode Laser - Half Legs - Single Session', 'price' => 1200],
            ['category' => 'Pico Diode Laser Hair Removal', 'name' => 'Pico Diode Laser - Brazilian - Single Session', 'price' => 1500],
            ['category' => 'Pico Diode Laser Hair Removal', 'name' => 'Pico Diode Laser - Upper Lip - 5 Sessions', 'price' => 3500],
            ['category' => 'Pico Diode Laser Hair Removal', 'name' => 'Pico Diode Laser - Beard - 5 Sessions', 'price' => 3800],
            ['category' => 'Pico Diode Laser Hair Removal', 'name' => 'Pico Diode Laser - Underarm - 5 Sessions', 'price' => 4500],
            ['category' => 'Pico Diode Laser Hair Removal', 'name' => 'Pico Diode Laser - Half Arms - 5 Sessions', 'price' => 5500],
            ['category' => 'Pico Diode Laser Hair Removal', 'name' => 'Pico Diode Laser - Full Arms - 5 Sessions', 'price' => 6000],
            ['category' => 'Pico Diode Laser Hair Removal', 'name' => 'Pico Diode Laser - Full Legs - 5 Sessions', 'price' => 9000],
            ['category' => 'Pico Diode Laser Hair Removal', 'name' => 'Pico Diode Laser - Half Legs - 5 Sessions', 'price' => 4500],
            ['category' => 'Pico Diode Laser Hair Removal', 'name' => 'Pico Diode Laser - Brazilian - 5 Sessions', 'price' => 7000],
            ['category' => 'Pico Diode Laser Hair Removal', 'name' => 'Pico Diode Laser - Upper Lip - 10 Sessions', 'price' => 4000],
            ['category' => 'Pico Diode Laser Hair Removal', 'name' => 'Pico Diode Laser - Beard - 10 Sessions', 'price' => 7000],
            ['category' => 'Pico Diode Laser Hair Removal', 'name' => 'Pico Diode Laser - Underarm - 10 Sessions', 'price' => 8000],
            ['category' => 'Pico Diode Laser Hair Removal', 'name' => 'Pico Diode Laser - Half Arms - 10 Sessions', 'price' => 6000],
            ['category' => 'Pico Diode Laser Hair Removal', 'name' => 'Pico Diode Laser - Full Arms - 10 Sessions', 'price' => 12000],
            ['category' => 'Pico Diode Laser Hair Removal', 'name' => 'Pico Diode Laser - Full Legs - 10 Sessions', 'price' => 18000],
            ['category' => 'Pico Diode Laser Hair Removal', 'name' => 'Pico Diode Laser - Half Legs - 10 Sessions', 'price' => 9000],
            ['category' => 'Pico Diode Laser Hair Removal', 'name' => 'Pico Diode Laser - Brazilian - 10 Sessions', 'price' => 13500],

            ['category' => 'Hyperpigmentation and Whitening', 'name' => 'Hyperpigmentation and Whitening - Face - Single Session', 'price' => 1500],
            ['category' => 'Hyperpigmentation and Whitening', 'name' => 'Hyperpigmentation and Whitening - Face - 5 Sessions', 'price' => 7000],
            ['category' => 'Hyperpigmentation and Whitening', 'name' => 'Hyperpigmentation and Whitening - Face - 10 Sessions', 'price' => 13500],
            ['category' => 'Hyperpigmentation and Whitening', 'name' => 'Hyperpigmentation and Whitening - Under Arm - Single Session', 'price' => 1000],
            ['category' => 'Hyperpigmentation and Whitening', 'name' => 'Hyperpigmentation and Whitening - Under Arm - 5 Sessions', 'price' => 4500],
            ['category' => 'Hyperpigmentation and Whitening', 'name' => 'Hyperpigmentation and Whitening - Under Arm - 10 Sessions', 'price' => 8500],
            ['category' => 'Hyperpigmentation and Whitening', 'name' => 'Hyperpigmentation and Whitening - Elbows - Single Session', 'price' => 1200],
            ['category' => 'Hyperpigmentation and Whitening', 'name' => 'Hyperpigmentation and Whitening - Elbows - 5 Sessions', 'price' => 5500],
            ['category' => 'Hyperpigmentation and Whitening', 'name' => 'Hyperpigmentation and Whitening - Elbows - 10 Sessions', 'price' => 10000],
            ['category' => 'Hyperpigmentation and Whitening', 'name' => 'Hyperpigmentation and Whitening - Knees - Single Session', 'price' => 1200],
            ['category' => 'Hyperpigmentation and Whitening', 'name' => 'Hyperpigmentation and Whitening - Knees - 5 Sessions', 'price' => 5500],
            ['category' => 'Hyperpigmentation and Whitening', 'name' => 'Hyperpigmentation and Whitening - Knees - 10 Sessions', 'price' => 10000],
            ['category' => 'Hyperpigmentation and Whitening', 'name' => 'Hyperpigmentation and Whitening - Bikini Line - Single Session', 'price' => 1800],
            ['category' => 'Hyperpigmentation and Whitening', 'name' => 'Hyperpigmentation and Whitening - Bikini Line - 5 Sessions', 'price' => 8500],
            ['category' => 'Hyperpigmentation and Whitening', 'name' => 'Hyperpigmentation and Whitening - Bikini Line - 10 Sessions', 'price' => 16000],
            ['category' => 'Hyperpigmentation and Whitening', 'name' => 'Hyperpigmentation and Whitening - Neck - Single Session', 'price' => 1500],
            ['category' => 'Hyperpigmentation and Whitening', 'name' => 'Hyperpigmentation and Whitening - Neck - 5 Sessions', 'price' => 7000],
            ['category' => 'Hyperpigmentation and Whitening', 'name' => 'Hyperpigmentation and Whitening - Neck - 10 Sessions', 'price' => 13500],
            ['category' => 'Hyperpigmentation and Whitening', 'name' => 'Hyperpigmentation and Whitening - Buttocks - Single Session', 'price' => 2200],
            ['category' => 'Hyperpigmentation and Whitening', 'name' => 'Hyperpigmentation and Whitening - Buttocks - 5 Sessions', 'price' => 10500],
            ['category' => 'Hyperpigmentation and Whitening', 'name' => 'Hyperpigmentation and Whitening - Buttocks - 10 Sessions', 'price' => 20000],
            ['category' => 'Skin Rejuvenation and Tightening', 'name' => 'Skin Rejuvenation and Tightening - Face', 'price' => 1500],
            ['category' => 'TCA Chemical Peel', 'name' => 'TCA Chemical Peel - Face', 'price' => 850],
            ['category' => 'TCA Chemical Peel', 'name' => 'TCA Chemical Peel - Underarms (UA)', 'price' => 500],
            ['category' => 'TCA Chemical Peel', 'name' => 'TCA Chemical Peel - Groin Area', 'price' => 1000],
            ['category' => 'TCA Chemical Peel', 'name' => 'TCA Chemical Peel - Buttocks', 'price' => 1500],
            ['category' => 'TCA Chemical Peel', 'name' => 'TCA Chemical Peel - Neck & Nape', 'price' => 1500],
            ['category' => 'TCA Chemical Peel', 'name' => 'TCA Chemical Peel - Arms', 'price' => 2000],
            ['category' => 'TCA Chemical Peel', 'name' => 'TCA Chemical Peel - Legs', 'price' => 3000],
            ['category' => 'TCA Chemical Peel', 'name' => 'TCA Chemical Peel - Full Body', 'price' => 6500],

            ['category' => 'Lashes Services', 'name' => 'Lash Lift', 'price' => 350],
            ['category' => 'Lashes Services', 'name' => 'Lash Tint', 'price' => 400],
            ['category' => 'Lashes Services', 'name' => 'Upper Lash and Lower Lash Perm', 'price' => 600],
            ['category' => 'Lashes Services', 'name' => 'Soft Volume', 'price' => 500],
            ['category' => 'Lashes Services', 'name' => 'Hybrid', 'price' => 600],
            ['category' => 'Lashes Services', 'name' => 'Classic', 'price' => 700],
            ['category' => 'Lashes Services', 'name' => 'Wet Look', 'price' => 800],
            ['category' => 'Lashes Services', 'name' => 'Volume', 'price' => 800],
            ['category' => 'Lashes Services', 'name' => 'Mega Volume', 'price' => 1000],
            ['category' => 'Lashes Services', 'name' => 'Lash Add-On Styles', 'price' => 200],
            ['category' => 'Lashes Services', 'name' => 'Lash Removal', 'price' => 150],
            ['category' => 'Lashes Services', 'name' => 'Lash Refill', 'price' => 200],

            ['category' => 'Pamper Collections', 'name' => 'Classic Foot Spa + Classic Manicure + Classic Pedicure', 'price' => 550],
            ['category' => 'Pamper Collections', 'name' => 'Gel Manicure + Gel Pedicure', 'price' => 700],
            ['category' => 'Pamper Collections', 'name' => 'Classic Foot Spa + Gel Manicure + Gel Pedicure', 'price' => 1000],
            ['category' => 'Pamper Collections', 'name' => 'Classic Manicure + Gel Pedicure', 'price' => 500],
            ['category' => 'Pamper Collections', 'name' => 'Manicure + Classic Foot Spa + Pedicure Cleaning Only', 'price' => 520],
            ['category' => 'Pamper Collections', 'name' => 'Classic Manicure + Gel Pedicure + Classic Foot Spa', 'price' => 850],
            ['category' => 'Pamper Collections', 'name' => 'Gel Manicure + Classic Pedicure + Classic Foot Spa', 'price' => 850],

            ['category' => 'Head and Scalp Spa', 'name' => 'Signature 45-Min Reset', 'price' => 1000],
            ['category' => 'Head and Scalp Spa', 'name' => 'Signature 60-Min Deep Release', 'price' => 1300],
            ['category' => 'Head and Scalp Spa', 'name' => 'The 90-Minute Signature Opulence', 'price' => 1500],

            ['category' => 'Paraffin Wax Therapy', 'name' => 'Hands', 'price' => 250],
            ['category' => 'Paraffin Wax Therapy', 'name' => 'Feet', 'price' => 300],

            ['category' => 'Pamper Packages', 'name' => 'Classic Pamper Package', 'price' => 550],
            ['category' => 'Pamper Packages', 'name' => 'Signature Relaxation Package', 'price' => 725],
            ['category' => 'Pamper Packages', 'name' => 'Glow & Polish Package', 'price' => 825],
            ['category' => 'Pamper Packages', 'name' => 'Premium Self-Care Package', 'price' => 825],
            ['category' => 'Pamper Packages', 'name' => 'Honey Bliss Package', 'price' => 825],
            ['category' => 'Pamper Packages', 'name' => 'Whitening Luxe Package', 'price' => 1000],
            ['category' => 'Pamper Packages', 'name' => 'Ultimate Detox Package', 'price' => 1000],
            ['category' => 'Pamper Packages', 'name' => 'VIP Spa Escape', 'price' => 1100],
            ['category' => 'Pamper Packages', 'name' => 'Royal Hands & Feet', 'price' => 900],
            ['category' => 'Pamper Packages', 'name' => 'Complete Spa Day', 'price' => 900],

            ['category' => 'Brows Services', 'name' => 'Eyebrow Lamination', 'price' => 450],
            ['category' => 'Brows Services', 'name' => 'Eyebrow Tint', 'price' => 250],
            ['category' => 'Brows Services', 'name' => 'Brow Lamination with Tint', 'price' => 550],
            ['category' => 'Brows Services', 'name' => 'Eyebrow Mapping', 'price' => 100],
            ['category' => 'Brows Services', 'name' => 'Eyebrow Shaving', 'price' => 100],
            ['category' => 'Brows Services', 'name' => 'Brow Threading', 'price' => 150],

            ['category' => 'Foot Spa Services', 'name' => "MM's Classic Foot Spa", 'price' => 350],
            ['category' => 'Foot Spa Services', 'name' => "MM's Deluxe Foot Spa with Pedicure", 'price' => 450],
            ['category' => 'Foot Spa Services', 'name' => "MM's Premium Foot Spa with Pedicure", 'price' => 550],
            ['category' => 'Foot Spa Services', 'name' => "MM's Milk & Honey Foot Ritual with Pedicure", 'price' => 650],
            ['category' => 'Foot Spa Services', 'name' => "MM's Foot Spa Detox with Pedicure", 'price' => 750],

            ['category' => 'Hand Spa Services', 'name' => "MM's Classic Hand Spa", 'price' => 300],
            ['category' => 'Hand Spa Services', 'name' => "MM's Signature Hand Spa", 'price' => 400],
            ['category' => 'Hand Spa Services', 'name' => "MM's Whitening Hand Spa", 'price' => 500],

            ['category' => 'Sauna', 'name' => 'Infrared Sauna', 'price' => 450],

            ['category' => 'Body Scrub Treatments', 'name' => "MM's Salt Glow Therapy Scrub", 'price' => 650],
            ['category' => 'Body Scrub Treatments', 'name' => 'Salt Glow Therapy + Sauna', 'price' => 850],
            ['category' => 'Body Scrub Treatments', 'name' => 'Salt Glow Therapy + Massage', 'price' => 1000],
            ['category' => 'Body Scrub Treatments', 'name' => 'Body Scrub + Sauna + Massage', 'price' => 1500],

            ['category' => 'Body Bleaching', 'name' => 'Full Body', 'price' => 3500],
            ['category' => 'Body Bleaching', 'name' => 'Full Arms & Chest', 'price' => 1500],
            ['category' => 'Body Bleaching', 'name' => 'Half Arms', 'price' => 800],
            ['category' => 'Body Bleaching', 'name' => 'Full Legs', 'price' => 2000],
            ['category' => 'Body Bleaching', 'name' => 'Half Legs', 'price' => 1200],
            ['category' => 'Body Bleaching', 'name' => 'Back & Nape', 'price' => 1500],

            ['category' => 'Waxing Services', 'name' => 'Eyebrow', 'price' => 200],
            ['category' => 'Waxing Services', 'name' => 'Upper Lip', 'price' => 150],
            ['category' => 'Waxing Services', 'name' => 'Underarm', 'price' => 250],
            ['category' => 'Waxing Services', 'name' => 'Bikini', 'price' => 500],
            ['category' => 'Waxing Services', 'name' => 'Brazilian', 'price' => 800],
            ['category' => 'Waxing Services', 'name' => 'Half Arm', 'price' => 500],
            ['category' => 'Waxing Services', 'name' => 'Full Arm', 'price' => 1000],
            ['category' => 'Waxing Services', 'name' => 'Half Leg', 'price' => 600],
            ['category' => 'Waxing Services', 'name' => 'Full Leg', 'price' => 1200],

            ['category' => 'Facial Services', 'name' => "MM's Basic Facial", 'price' => 450],
            ['category' => 'Facial Services', 'name' => 'Anti-acne Facial', 'price' => 550],
            ['category' => 'Facial Services', 'name' => 'Skin Tightening Facial', 'price' => 600],
            ['category' => 'Facial Services', 'name' => 'Skin Brightening Facial', 'price' => 700],
            ['category' => 'Facial Services', 'name' => 'Martini Royal Signature', 'price' => 850],
            ['category' => 'Facial Services', 'name' => 'Martini Mist Hydrafacial', 'price' => 1200],
            ['category' => 'Facial Services', 'name' => 'Microneedling Face', 'price' => 1500],
            ['category' => 'Facial Services', 'name' => 'Warts Removal', 'price' => 500],

            ['category' => 'Massage Services', 'name' => 'Swedish Relaxation Massage - 1 Hour', 'price' => 700],
            ['category' => 'Massage Services', 'name' => 'Swedish Relaxation Massage - 1.5 Hours', 'price' => 900],
            ['category' => 'Massage Services', 'name' => 'Swedish Relaxation Massage - 2 Hours', 'price' => 1200],
            ['category' => 'Massage Services', 'name' => 'Traditional Filipino Hilot - 1 Hour', 'price' => 800],
            ['category' => 'Massage Services', 'name' => 'Traditional Filipino Hilot - 1.5 Hours', 'price' => 1000],
            ['category' => 'Massage Services', 'name' => 'Traditional Filipino Hilot - 2 Hours', 'price' => 1200],
            ['category' => 'Massage Services', 'name' => 'Therapeutic Recovery Massage - 1 Hour', 'price' => 800],
            ['category' => 'Massage Services', 'name' => 'Therapeutic Recovery Massage - 1.5 Hours', 'price' => 1000],
            ['category' => 'Massage Services', 'name' => 'Therapeutic Recovery Massage - 2 Hours', 'price' => 1100],
            ['category' => 'Massage Services', 'name' => 'Thai Stretch Massage - 1 Hour', 'price' => 700],
            ['category' => 'Massage Services', 'name' => 'Thai Stretch Massage - 1.5 Hours', 'price' => 900],
            ['category' => 'Massage Services', 'name' => 'Thai Stretch Massage - 2 Hours', 'price' => 1100],
            ['category' => 'Massage Services', 'name' => 'Kids Massage - 1 Hour', 'price' => 350],
            ['category' => 'Massage Services', 'name' => 'Shiatsu Pressure Therapy - 1 Hour', 'price' => 800],
            ['category' => 'Massage Services', 'name' => 'Shiatsu Pressure Therapy - 1.5 Hours', 'price' => 900],
            ['category' => 'Massage Services', 'name' => 'Shiatsu Pressure Therapy - 2 Hours', 'price' => 1200],
            ['category' => 'Massage Services', 'name' => 'Deep Tissue Release - 1 Hour', 'price' => 800],
            ['category' => 'Massage Services', 'name' => 'Deep Tissue Release - 1.5 Hours', 'price' => 1000],
            ['category' => 'Massage Services', 'name' => 'Deep Tissue Release - 2 Hours', 'price' => 1200],
            ['category' => 'Massage Services', 'name' => 'Lymphatic Drainage Massage - 1 Hour', 'price' => 800],
            ['category' => 'Massage Services', 'name' => 'Lymphatic Drainage Massage - 1.5 Hours', 'price' => 1000],
            ['category' => 'Massage Services', 'name' => 'Lymphatic Drainage Massage - 2 Hours', 'price' => 1200],
            ['category' => 'Massage Services', 'name' => 'Hawaiian Healing Massage - 1 Hour', 'price' => 800],
            ['category' => 'Massage Services', 'name' => 'Hawaiian Healing Massage - 1.5 Hours', 'price' => 1000],
            ['category' => 'Massage Services', 'name' => 'Hawaiian Healing Massage - 2 Hours', 'price' => 1200],
            ['category' => 'Massage Services', 'name' => 'Martinis Signature Massage - 1 Hour', 'price' => 1000],
            ['category' => 'Massage Services', 'name' => 'Martinis Signature Massage - 1.5 Hours', 'price' => 1300],
            ['category' => 'Massage Services', 'name' => 'Martinis Signature Massage - 2 Hours', 'price' => 1500],

            ['category' => 'Massage Services', 'name' => 'Back Massage', 'price' => 400],
            ['category' => 'Massage Services', 'name' => 'Hands & Arm Relief', 'price' => 350],
            ['category' => 'Massage Services', 'name' => 'Arms & Hand', 'price' => 350],
            ['category' => 'Massage Services', 'name' => 'Feet & Legs', 'price' => 350],
            ['category' => 'Massage Services', 'name' => 'Head Massage', 'price' => 300],
            ['category' => 'Massage Services', 'name' => 'Foot Massage', 'price' => 300],
            ['category' => 'Massage Services', 'name' => 'Foot Reflex (Dagdagay)', 'price' => 450],

            ['category' => 'Beauty Drip', 'name' => 'Relumins IV Push - Single Session', 'price' => 1500],
            ['category' => 'Beauty Drip', 'name' => 'Relumins IV Push - 5 Sessions', 'price' => 6900],
            ['category' => 'Beauty Drip', 'name' => 'Relumins IV Push - 10 Sessions', 'price' => 12900],
            ['category' => 'Beauty Drip', 'name' => 'Relumins Signature Glow Drip - Single Session', 'price' => 2500],
            ['category' => 'Beauty Drip', 'name' => 'Relumins Signature Glow Drip - 3 Sessions', 'price' => 6900],
            ['category' => 'Beauty Drip', 'name' => 'Relumins Signature Glow Drip - 5 Sessions', 'price' => 10500],
            ['category' => 'Beauty Drip', 'name' => 'Relumins Signature Glow Drip - 10 Sessions', 'price' => 19000],


        ];

        foreach (collect($services)->sortBy([['category', 'asc'], ['name', 'asc']])->values() as $service) {
            Service::withTrashed()->updateOrCreate(
                [
                    'category' => $service['category'],
                    'name' => $service['name'],
                ],
                [
                    'price' => $service['price'],
                    'duration' => $this->durationFromName($service['name']),
                    'session_count' => $this->sessionsFromName($service['name']),
                    'description' => $this->descriptionFor($service['name'], $service['price']),
                    'requires_consent' => $this->requiresConsent($service['category'], $service['name']),
                    'is_active' => true,
                ]
            );

        }
    }

    private function descriptionFor(string $name, float|int $price): ?string
    {
        if ($name === 'Botox') {
            return 'Starts at PHP 180 per unit. Treatment areas include forehead lines, frown lines, crow\'s feet, Jawtox, Sweatox (underarms), bunny lines, Tinkerbell nose lift, gummy smile, lip lift, chin dimpling, platysmal bands, and Traptox. Units are customized based on individual needs and the treatment area. Final recommendations and pricing are provided during consultation.';
        }

        if ($name === 'Sclerotherapy - Per mL') {
            return 'Vein refinement treatment. PHP 2,000 per mL. Final assessment, dosage, and treatment plan are provided during consultation.';
        }

        if ($name === 'Stretchmarks Reduction Treatment - Per 2.5 mL') {
            return 'PHP 4,000 per 2.5 mL. Treatment areas include the abdomen, underarms, thighs, arms, tiger lines, inner thighs, and breast area. The amount used varies per client; final assessment and treatment plan are provided during consultation.';
        }

        if ($name === 'Acne, Scar & Keloid Management Treatment - Per mL') {
            return 'Price starts at PHP 250 per mL. Treatment suitability, number of sessions, and medication amount required vary per client. Final treatment plan and cost will be determined during consultation.';
        }

        if ($name === 'Weight Loss Program') {
            return 'Weight Loss packages are personalized for each client. Consultation is required to discuss the recommended program and package options. Final price and number of sessions will be determined during consultation.';
        }

        if (in_array($name, ['Mesoheal', 'Rejuran I', 'Rejuran S', 'Luhilo', 'Profhilo', 'PDRN Exosomes'], true)) {
            return 'An advanced skin revitalizing treatment that helps restore hydration, improve elasticity, and bring back a natural, youthful glow. Final treatment plan, price, and number of sessions will be determined during consultation.';
        }

        if (in_array($name, ['BIAB Overlay', 'Hard Gel Overlay', 'Soft Gel Extensions', 'Lash Refill', 'Warts Removal'], true)) {
            return 'Starting price. Final price may vary and will be confirmed at payment.';
        }

        if ($name === 'Removal Charges') {
            return 'Starts at PHP 150. Applicable to Gel Polish, Soft Gel Extensions, Hard Gel Extensions, BIAB Overlay, and Hard Gel Overlay. Removal of previous Martinis & Manicures work receives 50% off the removal fee.';
        }

        return $price == 0 ? 'Final price depends on the selected design, treatment plan, or add-ons.' : null;
    }

    private function moveExistingServiceCategories(): void
    {
        Service::withTrashed()
            ->where('category', 'Express Relief')
            ->update(['category' => 'Massage Services']);

        Service::withTrashed()
            ->where('category', 'Weight Loss Program')
            ->where('name', 'Weight Loss Program')
            ->update(['category' => 'Aesthetic Services']);
    }

    private function durationFromName(string $name): ?int
    {
        if (in_array($name, ['Back Massage', 'Hands & Arm Relief', 'Arms & Hand', 'Feet & Legs', 'Head Massage', 'Foot Massage', 'Foot Reflex (Dagdagay)'], true)) {
            return 30;
        }

        if (preg_match('/(\d+)[- ]Min(?:ute)?/i', $name, $matches)) {
            return (int) $matches[1];
        }

        if (preg_match('/(\d+(?:\.\d+)?) Hours?/i', $name, $matches)) {
            return (int) round((float) $matches[1] * 60);
        }

        return null;
    }

    private function requiresConsent(string $category, string $name): bool
    {
        if (in_array($category, ['Beauty Drip', 'Body Contouring', 'Body Bleaching', 'Pico Diode Laser Hair Removal', 'Hyperpigmentation and Whitening', 'Skin Rejuvenation and Tightening', 'TCA Chemical Peel'], true)) {
            return true;
        }

        return in_array($name, [
            'Microneedling Face',
            'Warts Removal',
            'Botox',
            'Sclerotherapy - Per mL',
            'Stretchmarks Reduction Treatment - Per 2.5 mL',
            'Acne, Scar & Keloid Management Treatment - Per mL',
            'Weight Loss Program',
            'Mesoheal',
            'Rejuran I',
            'Rejuran S',
            'Luhilo',
            'Profhilo',
            'PDRN Exosomes',
        ], true);
    }

    private function sessionsFromName(string $name): int
    {
        return preg_match('/(\d+) Sessions?/i', $name, $matches)
            ? max(1, (int) $matches[1])
            : 1;
    }
}
