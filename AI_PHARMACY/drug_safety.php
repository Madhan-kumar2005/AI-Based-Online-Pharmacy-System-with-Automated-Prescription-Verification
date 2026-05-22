<?php
/**
 * Drug Safety Intelligence Module
 * Checks for known drug interactions, overdose risks, and safety alerts
 */

class DrugSafetyIntelligence {

    // Known drug interaction pairs [drug1, drug2, severity (high/medium/low), description, recommendation]
    private static $interactions = [
        // HIGH SEVERITY
        ["aspirin",       "warfarin",     "high",   "Aspirin + Warfarin significantly increases bleeding risk. This combination can cause serious internal bleeding.", "Avoid combination. Consult physician immediately."],
        ["ibuprofen",     "warfarin",     "high",   "NSAIDs like Ibuprofen with Warfarin greatly increase risk of gastrointestinal bleeding.", "Do not use together. Use paracetamol for pain if anticoagulant therapy is needed."],
        ["metformin",     "alcohol",      "high",   "Metformin with alcohol increases risk of lactic acidosis, a rare but life-threatening condition.", "Strictly avoid alcohol during Metformin therapy."],
        ["tramadol",      "ssri",         "high",   "Tramadol with SSRIs/antidepressants can cause Serotonin Syndrome — a dangerous condition with confusion, rapid heart rate, and high temperature.", "Avoid combination. Physician review required."],
        ["sildenafil",    "nitrate",      "high",   "Sildenafil (Viagra) with nitrates causes severe blood pressure drop, potentially fatal.", "Absolutely contraindicated. Do not combine."],
        ["amoxicillin",   "warfarin",     "high",   "Amoxicillin can increase the anticoagulant effect of Warfarin, raising bleeding risk.", "Monitor INR closely. Physician supervision required."],
        ["digoxin",       "amiodarone",   "high",   "Amiodarone significantly increases Digoxin blood levels, risking toxicity (nausea, heart rhythm disturbances).", "Reduce Digoxin dose. Requires cardiac monitoring."],

        // MEDIUM SEVERITY
        ["ibuprofen",     "aspirin",      "medium", "Two NSAIDs together increase risk of stomach ulcers and kidney problems.", "Take only one NSAID at a time. Use with food."],
        ["metformin",     "ibuprofen",    "medium", "NSAIDs can reduce kidney blood flow and potentially increase Metformin levels, risking toxicity.", "Use with caution. Stay well hydrated."],
        ["amlodipine",    "simvastatin",  "medium", "Amlodipine can increase Simvastatin blood levels, raising risk of muscle pain (myopathy).", "Limit Simvastatin to 20mg/day. Report muscle pain."],
        ["ciprofloxacin", "antacid",      "medium", "Antacids reduce absorption of Ciprofloxacin, making the antibiotic less effective.", "Take Ciprofloxacin 2 hours before or 6 hours after antacids."],
        ["metoprolol",    "verapamil",    "medium", "Both slow heart rate; combination can cause dangerously slow heartbeat or heart block.", "Requires close cardiac monitoring by physician."],
        ["fluconazole",   "simvastatin",  "medium", "Fluconazole increases Simvastatin levels significantly, greatly increasing muscle damage risk.", "Pause Simvastatin during Fluconazole course."],
        ["paracetamol",   "warfarin",     "medium", "Regular high-dose Paracetamol can enhance Warfarin's blood-thinning effect.", "Limit Paracetamol to lowest effective dose. Monitor INR."],
        ["doxycycline",   "antacid",      "medium", "Antacids containing calcium or magnesium reduce Doxycycline absorption by up to 90%.", "Separate doses by at least 2-3 hours."],
        ["omeprazole",    "clopidogrel",  "medium", "Omeprazole reduces the anti-platelet effect of Clopidogrel, potentially reducing its heart-protective benefit.", "Use pantoprazole instead if a PPI is needed."],

        // LOW SEVERITY
        ["ibuprofen",     "paracetamol",  "low",    "Generally safe to use together for short-term pain; however, always follow dosage guidelines.", "Monitor total doses. Do not exceed recommended daily limits for either drug."],
        ["cetirizine",    "alcohol",      "low",    "Alcohol may enhance the sedating effect of Cetirizine (antihistamine).", "Avoid alcohol while taking antihistamines."],
        ["metformin",     "contrast",     "low",    "Contrast dye used in CT scans/imaging can temporarily affect kidney function and Metformin clearance.", "Consult physician before imaging procedures."],
        ["amoxicillin",   "contraceptive","low",    "Some antibiotics may slightly reduce effectiveness of oral contraceptives.", "Use additional contraceptive precautions during antibiotic course."],
        ["aspirin",       "ibuprofen",    "low",    "Ibuprofen may interfere with Aspirin's cardioprotective effects if taken before Aspirin.", "Take Aspirin 30-60 minutes before Ibuprofen if both needed."],
    ];

    // Medicines requiring extra age/dosage caution
    private static $ageSensitive = [
        "aspirin"      => ["age" => 12, "warning" => "Aspirin is not recommended for children under 12 due to risk of Reye's Syndrome."],
        "ibuprofen"    => ["age" => 6,  "warning" => "Ibuprofen should not be given to children under 6 months without medical advice."],
        "codeine"      => ["age" => 18, "warning" => "Codeine is contraindicated in patients under 18 due to risk of respiratory depression."],
        "tramadol"     => ["age" => 18, "warning" => "Tramadol is not approved for patients under 18 years old."],
        "metformin"    => ["age" => 10, "warning" => "Metformin use in children under 10 requires careful physician supervision."],
        "ciprofloxacin"=> ["age" => 18, "warning" => "Fluoroquinolones like Ciprofloxacin should generally be avoided in patients under 18."],
    ];

    // High dosage thresholds (per-tablet quantity) beyond which a warning is raised
    private static $dosageThresholds = [
        "paracetamol"  => ["max" => 8,  "warning" => "Paracetamol: Max 8 tablets (500mg) per day for adults. Overdose causes serious liver damage."],
        "ibuprofen"    => ["max" => 4,  "warning" => "Ibuprofen: Max 4 tablets (400mg) per day. Exceeding this risks stomach ulcers and kidney damage."],
        "aspirin"      => ["max" => 8,  "warning" => "Aspirin: Max 8 tablets (300mg) per day for pain. Higher doses increase bleeding risk."],
        "amoxicillin"  => ["max" => 6,  "warning" => "Amoxicillin: Prescribed quantity exceeds typical 3x daily dosing. Verify prescription."],
        "tramadol"     => ["max" => 8,  "warning" => "Tramadol: Max 8 tablets per day. Exceeding this increases seizure and dependency risk."],
        "metformin"    => ["max" => 6,  "warning" => "Metformin: High quantity detected. Ensure dose is physician-prescribed to avoid lactic acidosis risk."],
        "omeprazole"   => ["max" => 2,  "warning" => "Omeprazole: Normally 1-2 capsules per day. Long-term high doses affect magnesium levels."],
        "cetirizine"   => ["max" => 2,  "warning" => "Cetirizine: Max 1 tablet (10mg) per day for adults. Higher doses cause excessive sedation."],
        "codeine"      => ["max" => 8,  "warning" => "Codeine: High dose detected. Risk of respiratory depression and dependence."],
        "diclofenac"   => ["max" => 3,  "warning" => "Diclofenac: Max 150mg/day. Exceeding increases cardiovascular and GI risks."],
    ];

    /**
     * Main analysis function
     * @param array $medicines - list of medicine names detected
     * @param array $quantities - associated quantities (optional)
     * @return array - structured safety report
     */
    public static function analyze(array $medicines, array $quantities = []) {
        $medicines_lower = array_map('strtolower', $medicines);
        $interactions_found = [];
        $dosage_warnings = [];
        $age_warnings = [];
        $safe_count = 0;

        // --- Check pairwise drug interactions ---
        foreach (self::$interactions as $rule) {
            [$drug1, $drug2, $severity, $desc, $rec] = $rule;
            $found1 = self::fuzzyFind($drug1, $medicines_lower);
            $found2 = self::fuzzyFind($drug2, $medicines_lower);
            if ($found1 && $found2) {
                $interactions_found[] = [
                    "drug1"          => $found1,
                    "drug2"          => $found2,
                    "severity"       => $severity,
                    "description"    => $desc,
                    "recommendation" => $rec,
                ];
            }
        }

        // --- Check dosage thresholds ---
        foreach (self::$dosageThresholds as $drug => $rule) {
            $found = self::fuzzyFind($drug, $medicines_lower);
            if ($found) {
                // Try to find quantity for this medicine
                $idx = array_search($found, $medicines_lower);
                $qty = isset($quantities[$idx]) ? intval($quantities[$idx]) : 0;
                if ($qty > $rule['max']) {
                    $dosage_warnings[] = [
                        "medicine"   => $found,
                        "quantity"   => $qty,
                        "max"        => $rule['max'],
                        "warning"    => $rule['warning'],
                    ];
                }
            }
        }

        // --- Check age-sensitive medicines ---
        foreach (self::$ageSensitive as $drug => $rule) {
            $found = self::fuzzyFind($drug, $medicines_lower);
            if ($found) {
                $age_warnings[] = [
                    "medicine" => $found,
                    "min_age"  => $rule['age'],
                    "warning"  => $rule['warning'],
                ];
            }
        }

        // --- Safety score (deduct for issues) ---
        $safety_score = 100;
        foreach ($interactions_found as $i) {
            if ($i['severity'] === 'high')   $safety_score -= 30;
            if ($i['severity'] === 'medium') $safety_score -= 15;
            if ($i['severity'] === 'low')    $safety_score -= 5;
        }
        $safety_score -= count($dosage_warnings) * 10;
        $safety_score = max(0, $safety_score);

        $overall = 'safe';
        if ($safety_score < 40) $overall = 'danger';
        elseif ($safety_score < 75) $overall = 'caution';

        return [
            "safety_score"         => $safety_score,
            "overall"              => $overall,
            "interactions"         => $interactions_found,
            "dosage_warnings"      => $dosage_warnings,
            "age_warnings"         => $age_warnings,
            "total_issues"         => count($interactions_found) + count($dosage_warnings),
        ];
    }

    // Fuzzy match: check if a known drug name appears inside any detected medicine name
    private static function fuzzyFind(string $drug, array $list): ?string {
        foreach ($list as $med) {
            if (strpos($med, $drug) !== false || strpos($drug, $med) !== false) {
                return $med;
            }
        }
        return null;
    }

    // Render the drug safety HTML block
    public static function renderHTML(array $report): string {
        $html = '';
        $score = $report['safety_score'];
        $overall = $report['overall'];

        $scoreColor = $overall === 'safe' ? '#2d9d5e' : ($overall === 'caution' ? '#d97706' : '#e53e3e');
        $scoreLabel = $overall === 'safe' ? '✅ Safe Combination' : ($overall === 'caution' ? '⚠️ Use With Caution' : '🚨 Dangerous Combination');

        $html .= "<div style='display:flex;align-items:center;gap:18px;padding:18px;background:var(--bg);border-radius:var(--radius-sm);margin-bottom:16px;'>";
        $html .= "<div style='text-align:center;'><div style='font-family:Sora,sans-serif;font-size:2.2rem;font-weight:700;color:{$scoreColor};line-height:1;'>{$score}</div><div style='font-size:0.76rem;color:var(--text-muted);margin-top:2px;'>Safety Score</div></div>";
        $html .= "<div><div style='font-size:1.05rem;font-weight:700;color:{$scoreColor};'>{$scoreLabel}</div>";
        $html .= "<div style='font-size:0.88rem;color:var(--text-muted);margin-top:3px;'>" . count($report['interactions']) . " interaction(s) detected &nbsp;|&nbsp; " . count($report['dosage_warnings']) . " dosage warning(s)</div></div>";
        $html .= "</div>";

        if (empty($report['interactions']) && empty($report['dosage_warnings']) && empty($report['age_warnings'])) {
            $html .= "<div class='alert alert-success'>✅ No known drug interactions or safety issues detected for the prescribed medicines.</div>";
        }

        foreach ($report['interactions'] as $i) {
            $sev = $i['severity'];
            $sevClass = "severity-{$sev}";
            $sevLabel = strtoupper($sev) . " RISK";
            $sevColor = $sev === 'high' ? '#e53e3e' : ($sev === 'medium' ? '#d97706' : '#3182ce');
            $html .= "<div class='drug-interaction-card {$sevClass}'>";
            $html .= "<div class='drug-interaction-header'>⚡ " . htmlspecialchars(ucfirst($i['drug1'])) . " + " . htmlspecialchars(ucfirst($i['drug2'])) . " &nbsp;<span style='font-size:0.75rem;padding:2px 8px;background:{$sevColor}22;color:{$sevColor};border-radius:99px;'>{$sevLabel}</span></div>";
            $html .= "<div class='drug-interaction-body'>" . htmlspecialchars($i['description']) . "</div>";
            $html .= "<div style='margin-top:8px;font-size:0.85rem;font-weight:600;color:var(--text-muted);'>💡 " . htmlspecialchars($i['recommendation']) . "</div>";
            $html .= "</div>";
        }

        foreach ($report['dosage_warnings'] as $d) {
            $html .= "<div class='drug-interaction-card severity-medium'>";
            $html .= "<div class='drug-interaction-header'>⚠️ " . htmlspecialchars(ucfirst($d['medicine'])) . " — Dosage Alert</div>";
            $html .= "<div class='drug-interaction-body'>Prescribed quantity: <strong>{$d['quantity']}</strong> tablets. Recommended max per day: <strong>{$d['max']}</strong>. " . htmlspecialchars($d['warning']) . "</div>";
            $html .= "</div>";
        }

        foreach ($report['age_warnings'] as $a) {
            $html .= "<div class='drug-interaction-card severity-low'>";
            $html .= "<div class='drug-interaction-header'>🔵 " . htmlspecialchars(ucfirst($a['medicine'])) . " — Age Advisory</div>";
            $html .= "<div class='drug-interaction-body'>" . htmlspecialchars($a['warning']) . "</div>";
            $html .= "</div>";
        }

        return $html;
    }
}
?>