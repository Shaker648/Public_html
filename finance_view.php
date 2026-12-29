<?php
/*
 * finance_view.php — «التمويلات»: the texts and the deal card, shared by finance.php (first paint)
 * and finance_action.php (a card redrawn after a change, without reloading the page).
 */

function fin_txt(string $lang): array
{
    $ar = [
        'title' => 'التمويلات', 'subtitle' => 'تمويلات البنوك وعمولة المعرض — من الشاسيه حتى استلام العمولة',
        'dashboard' => 'الرئيسية', 'sold' => 'المباعة', 'perms' => 'الصلاحيات', 'installments' => 'التقسيط',
        'st_open' => 'تمويلات مفتوحة', 'st_loans' => 'إجمالي القروض', 'st_comm' => 'إجمالي العمولات',
        'st_got' => 'عمولات وصلت', 'st_wait' => 'عمولات منتظرة',
        'new' => 'تمويل جديد', 'new_sub' => 'املأ الخطوات بالترتيب — كل خطوة تظهر بعد التي قبلها',
        's_customer' => 'اسم العميل', 's_customer_ph' => 'اكتب اسم العميل بالكامل',
        's_chassis' => 'رقم الشاسيه', 's_chassis_ph' => 'الشاسيه كاملاً أو آخر 3 أرقام منه على الأقل',
        's_bank' => 'البنك', 's_bank_ph' => 'ابحث عن البنك…',
        's_loan' => 'قيمة القرض', 's_loan_ph' => 'اكتب المبلغ بالجنيه',
        's_rate' => 'نسبة العمولة', 's_rate_ph' => 'اختر النسبة',
        's_comm' => 'عمولة المعرض', 'comm_hint' => 'القرض × النسبة — يمكنك تعديلها يدوياً',
        'manual' => 'معدّلة يدوياً', 'auto' => 'محسوبة تلقائياً', 'recalc' => '↺ إرجاع للحساب التلقائي',
        'license' => 'تاريخ الرخصة', 'license_auto' => 'يُسجَّل تلقائياً بتاريخ اليوم عند الحفظ',
        'notes' => 'ملاحظات (اختياري)', 'save' => '💾 حفظ التمويل',
        'searching' => 'جاري البحث…', 'not_found' => 'لا توجد سيارة بهذا الشاسيه', 'pick_car' => 'اختر السيارة',
        'min_chars' => 'اكتب 3 أحرف على الأقل', 'type_more' => 'اكتب أرقاماً أكثر لتضييق البحث',
        'added_by' => 'أضاف السيارة', 'sold_to' => 'بيعت إلى', 'sold_by' => 'البائع', 'sold_at' => 'تاريخ البيع',
        'dealer' => 'تاجر', 'has_fin' => 'هذه السيارة عليها تمويل مسجل بالفعل', 'use_name' => 'استخدم اسم العميل من البيع',
        'loan' => 'القرض', 'rate' => 'النسبة', 'commission' => 'العمولة', 'loan_comm' => 'عمولة القرض',
        'got_loan' => 'القرض وصل', 'got_comm' => 'العمولة وصلت', 'tap_tick' => 'اضغط ✓ عند الاستلام', 'waiting' => 'لم يصل بعد',
        'last_comm' => 'آخر تعديل للعمولة', 'never_edited' => 'لم تُعدَّل منذ الإنشاء', 'created' => 'سُجّل بواسطة',
        'edit' => '✏️ تعديل', 'history' => '🕓 السجل', 'done' => '✓ تم', 'reopen' => '🔓 إعادة فتح', 'delete' => '🗑 حذف',
        'done_confirm' => 'إنهاء هذا التمويل؟ سينتقل إلى قسم «تمويلات منتهية» في صفحة السيارات المباعة.',
        'delete_confirm' => 'حذف هذا التمويل وسجله نهائياً؟',
        'reopen_confirm' => 'إعادة فتح هذا التمويل؟',
        'untick_confirm' => 'إلغاء علامة الاستلام؟',
        'search' => '🔎 ابحث: اسم العميل أو الشاسيه أو الموديل', 'all_banks' => 'كل البنوك',
        'f_all' => 'الكل', 'f_loan' => 'القرض لم يصل', 'f_comm' => 'العمولة لم تصل', 'f_both' => 'وصل الاثنان',
        'empty' => 'لا توجد تمويلات مفتوحة — ابدأ بتمويل جديد من الأعلى', 'empty_f' => 'لا توجد نتائج لهذا البحث',
        'banks' => '🏦 إدارة البنوك', 'bank_add' => 'إضافة بنك', 'bank_ar' => 'الاسم بالعربي', 'bank_en' => 'الاسم بالإنجليزي',
        'bank_hide' => 'إخفاء', 'bank_show' => 'إظهار', 'bank_hidden' => 'مخفي', 'bank_save' => 'حفظ', 'close' => 'إغلاق',
        'bank_note' => 'نفس القائمة تظهر في صفحة التقسيط. البنك المخفي لا يظهر في التمويلات الجديدة ولكن يبقى اسمه على القديمة.',
        'edit_title' => 'تعديل التمويل', 'hist_title' => 'سجل التمويل', 'hist_empty' => 'لا يوجد سجل',
        'saved' => '✓ تم حفظ التمويل', 'updated' => '✓ تم التعديل', 'done_ok' => '🏁 تم إنهاء التمويل — تجده في صفحة المباعة',
        'deleted' => '🗑 تم الحذف', 'err' => '⚠️ لم يتم — حاول مرة أخرى', 'err_fields' => '⚠️ أكمل كل الخطوات أولاً',
        'err_exists' => 'يوجد تمويل مفتوح لنفس السيارة — احفظ مرة أخرى للتأكيد', 'err_denied' => '⛔ ليس لديك صلاحية لهذا',
        'egp' => 'EGP', 'pound' => 'جنيه', 'per' => 'من', 'deal' => 'تمويل',
        'words_suffix' => 'جنيهاً مصرياً فقط لا غير',
        'license_edit' => 'تغيير التاريخ', 'cancel' => 'إلغاء',
    ];
    $en = [
        'title' => 'Car Financing', 'subtitle' => 'Bank financing and the dealership commission — from the chassis to the commission in hand',
        'dashboard' => 'Dashboard', 'sold' => 'Sold', 'perms' => 'Permissions', 'installments' => 'Installments',
        'st_open' => 'Open deals', 'st_loans' => 'Total loans', 'st_comm' => 'Total commission',
        'st_got' => 'Commission received', 'st_wait' => 'Commission pending',
        'new' => 'New financing', 'new_sub' => 'Fill the steps in order — each one appears after the one before',
        's_customer' => 'Customer name', 's_customer_ph' => 'Type the customer\'s full name',
        's_chassis' => 'Chassis number', 's_chassis_ph' => 'The full chassis, or at least its last 3 characters',
        's_bank' => 'Bank', 's_bank_ph' => 'Search a bank…',
        's_loan' => 'Loan amount', 's_loan_ph' => 'Type the amount in EGP',
        's_rate' => 'Commission rate', 's_rate_ph' => 'Pick the rate',
        's_comm' => 'Dealership commission', 'comm_hint' => 'Loan × rate — you can change it by hand',
        'manual' => 'Edited by hand', 'auto' => 'Calculated', 'recalc' => '↺ Back to the calculation',
        'license' => 'License date', 'license_auto' => 'Set automatically to today when saved',
        'notes' => 'Notes (optional)', 'save' => '💾 Save financing',
        'searching' => 'Searching…', 'not_found' => 'No car with this chassis', 'pick_car' => 'Pick the car',
        'min_chars' => 'Type at least 3 characters', 'type_more' => 'type more characters to narrow it down',
        'added_by' => 'Car added by', 'sold_to' => 'Sold to', 'sold_by' => 'Seller', 'sold_at' => 'Sold on',
        'dealer' => 'Dealer', 'has_fin' => 'This car already has a financing on record', 'use_name' => 'Use the customer name from the sale',
        'loan' => 'Loan', 'rate' => 'Rate', 'commission' => 'Commission', 'loan_comm' => 'Loan commission',
        'got_loan' => 'Loan received', 'got_comm' => 'Commission received', 'tap_tick' => 'Tap ✓ when it arrives', 'waiting' => 'Not yet',
        'last_comm' => 'Commission last edited', 'never_edited' => 'Not edited since created', 'created' => 'Recorded by',
        'edit' => '✏️ Edit', 'history' => '🕓 History', 'done' => '✓ Done', 'reopen' => '🔓 Reopen', 'delete' => '🗑 Delete',
        'done_confirm' => 'Close this financing? It moves to the "Closed financings" section on the Sold Vehicles page.',
        'delete_confirm' => 'Permanently delete this financing and its history?',
        'reopen_confirm' => 'Reopen this financing?',
        'untick_confirm' => 'Remove the received tick?',
        'search' => '🔎 Search: customer, chassis or model', 'all_banks' => 'All banks',
        'f_all' => 'All', 'f_loan' => 'Loan pending', 'f_comm' => 'Commission pending', 'f_both' => 'Both received',
        'empty' => 'No open financings — start a new one above', 'empty_f' => 'Nothing matches this search',
        'banks' => '🏦 Manage banks', 'bank_add' => 'Add a bank', 'bank_ar' => 'Arabic name', 'bank_en' => 'English name',
        'bank_hide' => 'Hide', 'bank_show' => 'Show', 'bank_hidden' => 'hidden', 'bank_save' => 'Save', 'close' => 'Close',
        'bank_note' => 'The same list is used on the Installments page. A hidden bank is not offered for new deals but keeps its name on old ones.',
        'edit_title' => 'Edit financing', 'hist_title' => 'Financing history', 'hist_empty' => 'No history',
        'saved' => '✓ Financing saved', 'updated' => '✓ Updated', 'done_ok' => '🏁 Financing closed — find it on the Sold page',
        'deleted' => '🗑 Deleted', 'err' => '⚠️ Not done — please try again', 'err_fields' => '⚠️ Complete every step first',
        'err_exists' => 'This car already has an open financing — save again to confirm', 'err_denied' => '⛔ You do not have permission for this',
        'egp' => 'EGP', 'pound' => 'EGP', 'per' => 'of', 'deal' => 'Deal',
        'words_suffix' => 'Egyptian pounds only',
        'license_edit' => 'Change date', 'cancel' => 'Cancel',
    ];
    return $lang === 'en' ? $en : $ar;
}

/** The permissions the card needs, read once. */
function fin_perm_flags(): array
{
    return [
        'edit'    => can('finance.edit_commission'),
        'tick'    => can('finance.tick'),
        'done'    => can('finance.done'),
        'delete'  => can('finance.delete'),
        'license' => can('finance.license_date'),
    ];
}

/** One open deal as a card (HTML). */
function fin_card_html(array $d, string $lang, array $P): string
{
    $T  = fin_txt($lang);
    $h  = fn($s) => htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8');
    $id = (int)$d['id'];
    $car = trim(($d['brand'] ?? '') . ' ' . ($d['model'] ?? ''));
    if ($car === '') $car = '🚗 #' . (int)$d['car_id'];
    $sub = trim(($d['trim_name'] ?? '') . ' ' . ($d['car_year'] ?? ''));
    $clr = $lang === 'ar' ? ($d['color_ar'] ?: $d['color']) : $d['color'];
    $br  = ($lang === 'ar' ? ($d['branch_ar'] ?? '') : ($d['branch_en'] ?? '')) ?: ($d['branch'] ?? '');
    [$stL, $stC] = fin_car_status((string)($d['car_status'] ?? ''), $lang);
    $bank = fin_bank_label(['name_ar' => $d['bank_ar'] ?? '', 'name_en' => $d['bank_en'] ?? ''], $lang);
    $loanOk = (int)$d['loan_received'] === 1;
    $commOk = (int)$d['comm_received'] === 1;
    $isDone = ($d['status'] ?? 'open') === 'done';
    $lic = !empty($d['license_date']) ? date('Y-m-d', strtotime($d['license_date'])) : '—';
    $search = mb_strtolower($d['customer_name'] . ' ' . $d['chassis'] . ' ' . $car . ' ' . $sub . ' ' . $bank);

    $json = $h(json_encode([
        'id' => $id, 'customer' => (string)$d['customer_name'], 'bank' => (int)$d['bank_id'],
        'loan' => (float)$d['loan_amount'], 'rate' => sprintf('%.2f', (float)$d['commission_rate']),
        'comm' => (float)$d['commission_amount'], 'manual' => (int)$d['commission_manual'], 'notes' => (string)($d['notes'] ?? ''),
        'car' => $car . ($sub !== '' ? ' · ' . $sub : ''), 'license' => $lic,
    ], JSON_UNESCAPED_UNICODE));

    $tick = function (string $which, bool $ok, string $label, float $amount, ?string $by, ?string $at) use ($T, $h, $lang, $P, $id, $isDone): string {
        $dis = (!$P['tick'] || $isDone) ? ' disabled' : '';
        return '<button type="button" class="tick ' . ($ok ? 'on' : '') . '" data-tick="' . $which . '" data-id="' . $id . '"' . $dis . '>'
             . '<span class="tk-box"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 12.5l4.5 4.5L19 7.5"/></svg></span>'
             . '<span class="tk-txt"><span class="tk-l">' . $h($label) . '</span>'
             . '<span class="tk-a">' . $h(fin_money($amount, $lang)) . '</span>'
             . '<span class="tk-s">' . ($ok ? '✅ ' . $h($which === 'loan' ? $T['got_loan'] : $T['got_comm']) . ' · ' . $h($by) . ' · ' . $h(fin_when($at, $lang)) : '⏳ ' . $h($P['tick'] && !$isDone ? $T['tap_tick'] : $T['waiting'])) . '</span>'
             . '</span></button>';
    };

    $o  = '<article class="deal' . ($loanOk && $commOk ? ' all-in' : '') . '" id="deal-' . $id . '" data-id="' . $id . '" data-bank="' . (int)$d['bank_id'] . '"'
        . ' data-loan="' . ($loanOk ? 1 : 0) . '" data-comm="' . ($commOk ? 1 : 0) . '" data-s="' . $h($search) . '" data-deal="' . $json . '">';
    $o .= '<div class="deal-glow"></div>';
    $o .= '<header class="deal-head"><div class="deal-car"><div class="dc-name">🚗 ' . $h($car) . '</div>'
        . '<div class="dc-sub">' . ($sub !== '' ? $h($sub) . ' · ' : '') . ($clr ? '🎨 ' . $h($clr) . ' · ' : '') . ($br ? '📍 ' . $h($br) : '') . '</div>'
        . '<div class="dc-ch">🔢 <span dir="ltr">' . $h($d['chassis']) . '</span> <span class="car-st ' . $h($stC) . '">' . $h($stL) . '</span></div></div>'
        . '<div class="deal-no">#' . $id . '</div></header>';

    $o .= '<div class="deal-who"><span class="who-c">🧑 ' . $h($d['customer_name']) . '</span><span class="who-b">🏦 ' . $h($bank) . '</span></div>';

    $o .= '<div class="deal-nums">'
        . '<div class="num"><span class="n-l">💰 ' . $h($T['loan']) . '</span><span class="n-v">' . $h(fin_money($d['loan_amount'], $lang)) . '</span></div>'
        . '<div class="num"><span class="n-l">📊 ' . $h($T['rate']) . '</span><span class="n-v" dir="ltr">' . $h(sprintf('%.2f', (float)$d['commission_rate'])) . '%</span></div>'
        . '<div class="num big"><span class="n-l">💵 ' . $h($T['commission']) . ((int)$d['commission_manual'] ? ' <em>✍️ ' . $h($T['manual']) . '</em>' : '') . '</span><span class="n-v">' . $h(fin_money($d['commission_amount'], $lang)) . '</span></div>'
        . '</div>';

    $o .= '<div class="seal-row"><div class="seal" title="' . $h($T['license']) . '"><span class="seal-ic">📜</span><span><span class="seal-l">' . $h($T['license']) . '</span><span class="seal-d" dir="ltr">' . $h($lic) . '</span></span>'
        . (($P['license'] && !$isDone) ? '<button type="button" class="seal-edit" data-act="license" data-id="' . $id . '" title="' . $h($T['license_edit']) . '">✏️</button>' : '') . '</div></div>';

    $o .= '<div class="deal-chips">'
        . '<span class="chip">➕ ' . $h($T['added_by']) . ': <b>' . $h($d['car_added_by'] ?: '—') . '</b>' . (!empty($d['car_added_at']) ? ' · ' . $h(date('Y-m-d', strtotime($d['car_added_at']))) : '') . '</span>'
        . '<span class="chip">✏️ ' . $h($T['last_comm']) . ': ' . (!empty($d['comm_edited_by']) ? '<b>' . $h($d['comm_edited_by']) . '</b> · ' . $h(fin_when($d['comm_edited_at'], $lang)) : $h($T['never_edited'])) . '</span>'
        . '<span class="chip">🧾 ' . $h($T['created']) . ': <b>' . $h($d['created_by']) . '</b> · ' . $h(fin_when($d['created_at'], $lang)) . '</span>'
        . '</div>';

    if (trim((string)($d['notes'] ?? '')) !== '') $o .= '<div class="deal-note">📝 ' . $h($d['notes']) . '</div>';

    $o .= '<div class="ticks">'
        . $tick('loan', $loanOk, $T['loan'], (float)$d['loan_amount'], $d['loan_received_by'] ?? '', $d['loan_received_at'] ?? '')
        . $tick('comm', $commOk, $T['loan_comm'], (float)$d['commission_amount'], $d['comm_received_by'] ?? '', $d['comm_received_at'] ?? '')
        . '</div>';

    $o .= '<footer class="deal-acts">';
    if ($P['edit'] && !$isDone) $o .= '<button type="button" class="da" data-act="edit" data-id="' . $id . '">' . $h($T['edit']) . '</button>';
    $o .= '<button type="button" class="da" data-act="history" data-id="' . $id . '">' . $h($T['history']) . '</button>';
    if ($P['delete']) $o .= '<button type="button" class="da del" data-act="delete" data-id="' . $id . '">' . $h($T['delete']) . '</button>';
    if ($P['done'] && !$isDone) $o .= '<button type="button" class="da done" data-act="done" data-id="' . $id . '">' . $h($T['done']) . '</button>';
    $o .= '</footer></article>';
    return $o;
}
