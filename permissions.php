<?php
/*
 * permissions.php — central permission engine.
 *
 * HOW IT WORKS
 *  - Every page / feature in the system has a permission KEY (see perm_catalog()).
 *  - The BUILT-IN DEFAULTS below reproduce exactly how the site behaved before
 *    this system existed (admin / manager / sales hard-coded checks).
 *  - The admin can override any default per ROLE, and additionally per USER,
 *    from permissions_admin.php (reached via the Users page).
 *  - Overrides are stored in two tables (auto-created on first use):
 *        role_permissions (role, perm_key, allowed)
 *        user_permissions (user_id, perm_key, allowed)
 *  - Resolution order:  user override → role override → built-in default.
 *  - "Reset to default" simply deletes the override rows.
 *
 * SAFETY LOCKS (cannot be changed from the UI, enforced here):
 *  - page.dashboard is ALWAYS allowed (denying it would create redirect loops).
 *  - The admin role can NEVER lose page.users — that page is the door to the
 *    permission manager, so an admin can never lock themselves out.
 *  - permissions_admin.php itself is hard-coded admin-only.
 *
 * USAGE (auth.php already includes this file on every protected page):
 *      if (can('page.forecast')) { ... }        // feature check
 *      perm_require('page.forecast');           // gate a whole page (redirects)
 */

/**
 * The full permission catalog: every key, grouped for the admin UI,
 * with bilingual labels + descriptions and built-in defaults.
 * 'd' = defaults for [admin, manager, sales] (1 = allowed, 0 = denied).
 * 'locked' => 'all'   : always allowed for everyone (not editable).
 * 'locked' => 'admin' : always allowed for the admin role (editable for others).
 */
function perm_catalog(): array
{
    return [

        'pages_main' => [
            'ar' => 'الصفحات الأساسية', 'en' => 'Main Pages', 'icon' => '🏠',
            'perms' => [
                'page.dashboard' => [
                    'ar' => 'الرئيسية (لوحة التحكم)', 'en' => 'Dashboard (home page)',
                    'dar' => 'الصفحة الرئيسية بعد تسجيل الدخول — مسموحة للجميع دائماً',
                    'den' => 'The home page after login — always allowed for everyone',
                    'd' => [1, 1, 1], 'locked' => 'all',
                ],
                'page.stock_report' => [
                    'ar' => 'تقرير المخزون', 'en' => 'Stock Report page',
                    'dar' => 'فتح صفحة تقرير المخزون وعرضها', 'den' => 'Open and view the stock report page',
                    'd' => [1, 1, 1],
                ],
                'page.prices' => [
                    'ar' => 'صفحة الأسعار', 'en' => 'Prices page',
                    'dar' => 'فتح صفحة إدارة الأسعار', 'den' => 'Open the price management page',
                    'd' => [1, 1, 1],
                ],
                'page.attendance' => [
                    'ar' => 'صفحة البصمة (الحضور)', 'en' => 'Attendance (Basma) page',
                    'dar' => 'تسجيل الحضور والانصراف', 'den' => 'Check-in / check-out page',
                    'd' => [1, 1, 1],
                ],
                'page.vehicle_timeline' => [
                    'ar' => 'رحلة السيارة (التايم لاين)', 'en' => 'Vehicle timeline (journey)',
                    'dar' => 'عرض تاريخ وحركات أي سيارة', 'den' => 'View any vehicle\'s history and movements',
                    'd' => [1, 1, 1],
                ],
            ],
        ],

        'pages_vehicles' => [
            'ar' => 'صفحات إدارة السيارات', 'en' => 'Vehicle Management Pages', 'icon' => '🚗',
            'perms' => [
                'page.add_vehicle' => [
                    'ar' => 'إضافة سيارة', 'en' => 'Add Vehicle page',
                    'dar' => 'إضافة سيارات جديدة للمخزون', 'den' => 'Add new vehicles to inventory',
                    'd' => [1, 1, 0],
                ],
                'page.edit_vehicle' => [
                    'ar' => 'تعديل سيارة', 'en' => 'Edit Vehicle page',
                    'dar' => 'تعديل بيانات سيارة موجودة', 'den' => 'Edit an existing vehicle\'s data',
                    'd' => [1, 1, 0],
                ],
                'page.transfer_vehicle' => [
                    'ar' => 'نقل سيارة بين الفروع', 'en' => 'Transfer Vehicle page',
                    'dar' => 'نقل السيارات بين الفروع', 'den' => 'Move vehicles between branches',
                    'd' => [1, 1, 0],
                ],
                'page.sold_vehicle' => [
                    'ar' => 'بيع سيارة', 'en' => 'Sell Vehicle page',
                    'dar' => 'تسجيل بيع سيارة (عميل أو تاجر)', 'den' => 'Record a vehicle sale (customer or dealer)',
                    'd' => [1, 1, 0],
                ],
                'page.receive_shipment' => [
                    'ar' => 'استلام شحنة', 'en' => 'Receive Shipment page',
                    'dar' => 'استلام شحنات سيارات جديدة', 'den' => 'Receive new vehicle shipments',
                    'd' => [1, 1, 0],
                ],
                'page.qr_stickers' => [
                    'ar' => 'ملصقات QR', 'en' => 'QR Stickers page',
                    'dar' => 'طباعة ملصقات QR للسيارات', 'den' => 'Print QR stickers for vehicles',
                    'd' => [1, 1, 0],
                ],
                'page.consignment_return' => [
                    'ar' => 'إرجاع سيارة أمانة', 'en' => 'Consignment (Amana) return',
                    'dar' => 'إرجاع سيارة أمانة إلى المخزون', 'den' => 'Return a consignment car back to stock',
                    'd' => [1, 1, 0],
                ],
            ],
        ],

        'pages_admin' => [
            'ar' => 'صفحات الإدارة والتقارير', 'en' => 'Admin & Reports Pages', 'icon' => '📊',
            'perms' => [
                'page.sold_inventory' => [
                    'ar' => 'السيارات المباعة', 'en' => 'Sold Inventory page',
                    'dar' => 'عرض كل السيارات المباعة وتفاصيلها', 'den' => 'View all sold vehicles and their details',
                    'd' => [1, 0, 0],
                ],
                'sold.revert' => [
                    'ar' => 'إرجاع سيارة مباعة للمخزون', 'en' => 'Return a sold car to inventory',
                    'dar' => 'إلغاء البيع وإرجاع السيارة كسيارة متاحة في المخزون (يظهر في رحلة السيارة أنها بيعت ثم رجعت)',
                    'den' => 'Cancel a sale and put the car back as available stock (the timeline shows it was sold then returned)',
                    'd' => [1, 0, 0],
                ],
                'sold.edit' => [
                    'ar' => 'تعديل بيانات المشتري في المبيعات', 'en' => 'Edit the buyer on a sale',
                    'dar' => 'تعديل اسم/هاتف العميل أو اسم التاجر الذي بيعت له السيارة',
                    'den' => 'Edit the customer name/phone or dealer name a car was sold to',
                    'd' => [1, 0, 0],
                ],
                'sold.finance_section' => [
                    'ar' => 'قسم التمويلات المنتهية في المباعة', 'en' => 'Closed financings on the Sold page',
                    'dar' => 'رؤية قسم «💳 تمويلات منتهية» داخل صفحة السيارات المباعة (البنك، القرض، العمولة، ومن أنهاها)',
                    'den' => 'See the "💳 Closed financings" section on the Sold Vehicles page (bank, loan, commission, who closed it)',
                    'd' => [1, 0, 0],
                ],
                'page.sales_analytics' => [
                    'ar' => 'تحليلات المبيعات', 'en' => 'Sales Analytics page',
                    'dar' => 'إحصائيات وتحليلات المبيعات', 'den' => 'Sales statistics and analytics',
                    'd' => [1, 0, 0],
                ],
                'page.forecast' => [
                    'ar' => 'التوقعات', 'en' => 'Forecast page',
                    'dar' => 'توقعات المبيعات والمخزون', 'den' => 'Sales and stock forecasting',
                    'd' => [1, 0, 0],
                ],
                'page.incoming_cars' => [
                    'ar' => 'السيارات الواردة (الألوان)', 'en' => 'Incoming Cars page',
                    'dar' => 'متابعة السيارات الواردة والألوان', 'den' => 'Track incoming cars and colors',
                    'd' => [1, 0, 0],
                ],
                'page.price_history' => [
                    'ar' => 'سجل تغيّرات الأسعار', 'en' => 'Price History page',
                    'dar' => 'عرض تاريخ تعديلات الأسعار', 'den' => 'View the history of price changes',
                    'd' => [1, 0, 0],
                ],
                'page.attendance_admin' => [
                    'ar' => 'سجل البصمة (إدارة)', 'en' => 'Attendance Log (admin)',
                    'dar' => 'عرض سجل حضور كل الموظفين', 'den' => 'View all employees\' attendance log',
                    'd' => [1, 0, 0],
                ],
                'page.attendance_export' => [
                    'ar' => 'تصدير تقارير البصمة', 'en' => 'Attendance export',
                    'dar' => 'تصدير تقارير الحضور (إكسل)', 'den' => 'Export attendance reports (Excel)',
                    'd' => [1, 0, 0],
                ],
                'page.branch_geo' => [
                    'ar' => 'مواقع الفروع (GPS)', 'en' => 'Branch locations (GPS)',
                    'dar' => 'ضبط إحداثيات الفروع للبصمة', 'den' => 'Configure branch GPS coordinates for attendance',
                    'd' => [1, 0, 0],
                ],
            ],
        ],

        'pages_users' => [
            'ar' => 'إدارة المستخدمين', 'en' => 'User Management', 'icon' => '👥',
            'perms' => [
                'page.users' => [
                    'ar' => 'صفحة المستخدمين', 'en' => 'Users page',
                    'dar' => 'عرض قائمة المستخدمين — لا يمكن سحبها من الأدمن أبداً',
                    'den' => 'View the users list — can never be taken away from admins',
                    'd' => [1, 0, 0], 'locked' => 'admin',
                ],
                'page.add_user' => [
                    'ar' => 'إضافة مستخدم', 'en' => 'Add User',
                    'dar' => 'إنشاء حسابات مستخدمين جديدة', 'den' => 'Create new user accounts',
                    'd' => [1, 0, 0],
                ],
                'page.edit_user' => [
                    'ar' => 'تعديل مستخدم', 'en' => 'Edit User',
                    'dar' => 'تعديل بيانات ودور أي مستخدم', 'den' => 'Edit any user\'s data and role',
                    'd' => [1, 0, 0],
                ],
                'page.reset_user_password' => [
                    'ar' => 'إعادة تعيين كلمة المرور', 'en' => 'Reset user password',
                    'dar' => 'إعادة تعيين كلمة مرور أي مستخدم', 'den' => 'Reset any user\'s password',
                    'd' => [1, 0, 0],
                ],
                'action.toggle_user' => [
                    'ar' => 'تفعيل / تعطيل مستخدم', 'en' => 'Enable / disable user',
                    'dar' => 'تفعيل أو تعطيل حسابات المستخدمين', 'den' => 'Activate or deactivate user accounts',
                    'd' => [1, 0, 0],
                ],
                'page.user_activity' => [
                    'ar' => 'نشاط المستخدمين', 'en' => 'User activity page',
                    'dar' => 'عرض سجل نشاط أي مستخدم', 'den' => 'View any user\'s activity log',
                    'd' => [1, 0, 0],
                ],
                'page.devices' => [
                    'ar' => 'الأجهزة المسجّلة', 'en' => 'Signed-in devices',
                    'dar' => 'رؤية الموبايلات والأجهزة التي يُستخدم عليها كل حساب، وتسجيل خروج جهاز أو شخص',
                    'den' => 'See the phones and computers each account is used on, and sign a device or a person out',
                    'd' => [1, 0, 0],
                ],
            ],
        ],

        'finance' => [
            'ar' => 'التمويلات وعمولات البنوك', 'en' => 'Car Financing & Bank Commission', 'icon' => '💳',
            'perms' => [
                'page.finance' => [
                    'ar' => 'صفحة التمويلات', 'en' => 'Financing page',
                    'dar' => 'فتح صفحة التمويلات ورؤية كل التمويلات المفتوحة: العميل، السيارة، البنك، القرض والعمولة',
                    'den' => 'Open the financing page and see every open deal: customer, car, bank, loan and commission',
                    'd' => [1, 0, 0],
                ],
                'finance.create' => [
                    'ar' => 'إضافة تمويل جديد', 'en' => 'Add a new financing',
                    'dar' => 'تسجيل تمويل: اسم العميل، الشاسيه، البنك، قيمة القرض ونسبة العمولة',
                    'den' => 'Record a deal: customer name, chassis, bank, loan amount and commission rate',
                    'd' => [1, 0, 0],
                ],
                'finance.edit_commission' => [
                    'ar' => 'تعديل العمولة', 'en' => 'Edit the commission',
                    'dar' => 'تغيير نسبة العمولة أو قيمتها أو القرض أو البنك — يُسجَّل من عدّل ومتى',
                    'den' => 'Change the commission rate or amount, the loan or the bank — who and when is recorded',
                    'd' => [1, 0, 0],
                ],
                'finance.tick' => [
                    'ar' => 'علامات الاستلام (القرض / العمولة)', 'en' => 'Received ticks (loan / commission)',
                    'dar' => 'وضع أو إلغاء علامة ✓ أن القرض وصل أو أن العمولة وصلت',
                    'den' => 'Tick or untick that the loan arrived or that the commission arrived',
                    'd' => [1, 0, 0],
                ],
                'finance.done' => [
                    'ar' => 'زر «تم» لإنهاء التمويل', 'en' => '"Done" button to close a deal',
                    'dar' => 'إنهاء التمويل ونقله لقسم التمويلات المنتهية في صفحة المباعة، وإعادة فتحه',
                    'den' => 'Close a deal and move it to the closed section on the Sold page, and reopen it',
                    'd' => [1, 0, 0],
                ],
                'finance.license_date' => [
                    'ar' => 'تعديل تاريخ الرخصة', 'en' => 'Change the license date',
                    'dar' => 'تاريخ الرخصة يُسجَّل تلقائياً يوم حفظ التمويل — هذه الصلاحية تسمح بتغييره',
                    'den' => 'The license date is set automatically on the day the deal is saved — this allows changing it',
                    'd' => [1, 0, 0],
                ],
                'finance.delete' => [
                    'ar' => 'حذف تمويل', 'en' => 'Delete a financing',
                    'dar' => 'حذف التمويل وسجله نهائياً', 'den' => 'Permanently delete a deal and its history',
                    'd' => [1, 0, 0],
                ],
                'finance.banks' => [
                    'ar' => 'إدارة قائمة البنوك', 'en' => 'Manage the bank list',
                    'dar' => 'إضافة بنك، تعديل اسمه، أو إخفاؤه — القائمة نفسها تظهر في التقسيط',
                    'den' => 'Add a bank, rename it, or hide it — the same list is used by Installments',
                    'd' => [1, 0, 0],
                ],
            ],
        ],

        'dashboard' => [
            'ar' => 'تفاصيل لوحة التحكم', 'en' => 'Dashboard Details', 'icon' => '🎛️',
            'perms' => [
                'dash.stat_total' => [
                    'ar' => 'كارت إجمالي السيارات', 'en' => 'Total-vehicles stat card',
                    'dar' => 'رؤية العدد الإجمالي للسيارات (بدلاً من القفل ••••)',
                    'den' => 'See the real total vehicle count (instead of the •••• lock)',
                    'd' => [1, 0, 0],
                ],
                'dash.stat_sold' => [
                    'ar' => 'كارت السيارات المباعة', 'en' => 'Sold-vehicles stat card',
                    'dar' => 'رؤية عدد المبيعات والرابط لصفحة المباعة',
                    'den' => 'See the sold count and the link to the sold inventory',
                    'd' => [1, 0, 0],
                ],
                'dash.stat_amana' => [
                    'ar' => 'كارت سيارات الأمانة', 'en' => 'Consignment (Amana) stat card',
                    'dar' => 'رؤية عدد سيارات الأمانة', 'den' => 'See the consignment vehicles count',
                    'd' => [1, 1, 0],
                ],
                'dash.amana_section' => [
                    'ar' => 'قسم سيارات الأمانة', 'en' => 'Consignment (Amana) section',
                    'dar' => 'رؤية شريط سيارات الأمانة وتفاصيلها (التاجر، التاريخ، المؤقت)',
                    'den' => 'See the consignment strip and its details (dealer, date, timer)',
                    'd' => [1, 1, 0],
                ],
                'dash.amana_actions' => [
                    'ar' => 'أزرار الأمانة (بيع / إرجاع)', 'en' => 'Amana actions (sell / return)',
                    'dar' => 'أزرار "تم البيع" و"إرجاع السيارة" في شريط الأمانة',
                    'den' => 'The "Mark Sold" and "Return Car" buttons in the amana strip',
                    'd' => [1, 1, 0],
                ],
                'dash.sold_section' => [
                    'ar' => 'قسم السيارات المباعة', 'en' => 'Sold vehicles section',
                    'dar' => 'رؤية كروت السيارات المباعة أسفل الرئيسية',
                    'den' => 'See the sold vehicle cards at the bottom of the dashboard',
                    'd' => [1, 0, 0],
                ],
                'dash.quotes_edit' => [
                    'ar' => 'تعديل العبارات التحفيزية', 'en' => 'Edit motivational quotes',
                    'dar' => 'زر ✏️ لتعديل عبارات البانر المتحرك', 'den' => 'The ✏️ button that edits the animated quote banner',
                    'd' => [1, 0, 0],
                ],
                'dash.btn_edit' => [
                    'ar' => 'زر تعديل على كارت السيارة', 'en' => 'Edit button on car card',
                    'dar' => 'إظهار زر "تعديل" على كروت السيارات', 'den' => 'Show the "Edit" button on vehicle cards',
                    'd' => [1, 1, 0],
                ],
                'dash.btn_transfer' => [
                    'ar' => 'زر نقل على كارت السيارة', 'en' => 'Transfer button on car card',
                    'dar' => 'إظهار زر "نقل" على كروت السيارات', 'den' => 'Show the "Transfer" button on vehicle cards',
                    'd' => [1, 1, 0],
                ],
                'dash.btn_sell' => [
                    'ar' => 'زر بيع على كارت السيارة', 'en' => 'Sell button on car card',
                    'dar' => 'إظهار زر "بيع" على كروت السيارات', 'den' => 'Show the "Sell" button on vehicle cards',
                    'd' => [1, 1, 0],
                ],
                'dash.wa_customer' => [
                    'ar' => 'واتساب عميل', 'en' => 'Customer WhatsApp button',
                    'dar' => 'زر مشاركة السيارة مع عميل عبر واتساب', 'den' => 'Share a car with a customer via WhatsApp',
                    'd' => [1, 1, 1],
                ],
                'dash.wa_customer_price' => [
                    'ar' => 'سعر العميل في رسالة الواتساب', 'en' => 'Customer price in WhatsApp',
                    'dar' => 'تضمين سعر البيع تلقائياً في رسالة الواتساب',
                    'den' => 'Auto-include the selling price in the WhatsApp message',
                    'd' => [1, 1, 0],
                ],
                'dash.wa_dealer' => [
                    'ar' => 'واتساب تاجر', 'en' => 'Dealer WhatsApp button',
                    'dar' => 'زر مشاركة السيارة مع تاجر (بسعر التاجر)', 'den' => 'Share a car with a dealer (with trade price)',
                    'd' => [1, 1, 0],
                ],
                'dash.activity' => [
                    'ar' => 'النشاط المباشر ومين أونلاين', 'en' => 'Live activity & who is online',
                    'dar' => 'شريط «اللي بيحصل دلوقتي» ومين فاتح النظام حالياً (البيع يظهر بدون اسم البائع)',
                    'den' => 'The "happening now" strip and who has the system open (sales show without the seller name)',
                    'd' => [1, 1, 1],   // everyone (asked for)
                ],
                'dash.nav_attendance' => [
                    'ar' => 'زر البصمة في الشريط السفلي', 'en' => 'Attendance button in bottom nav',
                    'dar' => 'إظهار زر البصمة في شريط التنقل السفلي (افتراضياً يظهر لغير الأدمن)',
                    'den' => 'Show the Basma button in the bottom nav (default: non-admins only)',
                    'd' => [0, 1, 1],
                ],
            ],
        ],

        'prices' => [
            'ar' => 'تفاصيل صفحة الأسعار', 'en' => 'Prices Page Details', 'icon' => '💲',
            'perms' => [
                'prices.edit' => [
                    'ar' => 'تعديل الأسعار', 'en' => 'Edit prices',
                    'dar' => 'إضافة وتعديل وحذف الأسعار والموديلات', 'den' => 'Add, edit and delete prices and models',
                    'd' => [1, 1, 0],
                ],
                'prices.trade_price' => [
                    'ar' => 'رؤية سعر التاجر', 'en' => 'See trade price',
                    'dar' => 'رؤية عمود سعر التاجر (يظهر مقفولاً 🔒 لمن لا يملك الصلاحية)',
                    'den' => 'See the trade price column (shows locked 🔒 without this permission)',
                    'd' => [1, 1, 0],
                ],
            ],
        ],

        'ads' => [
            'ar' => 'إدارة الإعلانات', 'en' => 'Ad Manager', 'icon' => '📣',
            'perms' => [
                'page.ads' => [
                    'ar' => 'صفحة إدارة الإعلانات', 'en' => 'Ad Manager page',
                    'dar' => 'فتح صفحة الإعلانات — إعلانات السيارات على دوبيزل وكونتكت وفيسبوك وإنستجرام',
                    'den' => 'Open the ad manager — car listings on Dubizzle, Contact, Facebook and Instagram',
                    'd' => [1, 0, 0],
                ],
                'ads.create' => [
                    'ar' => 'إضافة وتجديد الإعلانات', 'en' => 'Create and renew ads',
                    'dar' => 'نشر إعلان جديد لسيارة على أي منصة، وتجديد إعلان قارب على الانتهاء',
                    'den' => 'Post a new ad for a car on any platform, and renew one that is about to expire',
                    'd' => [1, 0, 0],
                ],
                'ads.close' => [
                    'ar' => 'إغلاق الإعلانات', 'en' => 'Close ads',
                    'dar' => 'إنهاء إعلان نشط — مثلاً عند بيع السيارة حتى لا تُصرف نقاط على سيارة لم تعد موجودة',
                    'den' => 'End a live ad, for example once the car is sold, so points are not spent on a car you no longer have',
                    'd' => [1, 0, 0],
                ],
                'ads.cost' => [
                    'ar' => 'رؤية تكلفة الإعلانات', 'en' => 'See ad cost',
                    'dar' => 'رؤية النقاط والمبالغ المدفوعة على كل إعلان',
                    'den' => 'See the points and money spent on each ad',
                    'd' => [1, 0, 0],
                ],
                'ads.platforms' => [
                    'ar' => 'إعدادات المنصات', 'en' => 'Platform settings',
                    'dar' => 'تعديل المنصات — المدة الافتراضية، نوع التكلفة، وهل الإعلان يتطلب اسم بائع',
                    'den' => 'Edit the platforms: default duration, cost type, and whether an ad requires a salesman',
                    'd' => [1, 0, 0],
                ],
            ],
        ],

        'notifications' => [
            'ar' => 'إشعارات الموبايل', 'en' => 'Phone notifications', 'icon' => '🔔',
            'perms' => [
                'page.notifications_admin' => [
                    'ar' => 'التحكم في الإشعارات', 'en' => 'Notification control',
                    'dar' => 'تحديد من يستلم إشعار كل حدث (بيع، نقل، حجز…)، ورؤية كل الأجهزة المربوطة وسجل الإرسال',
                    'den' => 'Choose who gets each event (sale, transfer, reservation…), see every linked phone and the delivery log',
                    'd' => [1, 0, 0],
                ],
                'page.lockdown' => [
                    'ar' => 'إيقاف النظام', 'en' => 'Stop the system',
                    'dar' => 'إيقاف النظام عن أي موظف مع سبب، والتحكم في البصمة أثناء الإيقاف، وفتح النظام',
                    'den' => 'Stop the system for anyone with a reason, control the clock-in during the stop, and unlock',
                    'd' => [1, 0, 0],
                ],
                'page.stock_check' => [
                    'ar' => 'الجرد المفاجئ', 'en' => 'Surprise stock check',
                    'dar' => 'إرسال جرد مفاجئ لفرع: تحديد المكلَّف والمدة، ومتابعة النتيجة وفتح النظام لمن توقف عنه',
                    'den' => 'Send a surprise stock check to a branch: pick who does it and the time, follow the result and unlock',
                    'd' => [1, 0, 0],
                ],
                'page.notifications' => [
                    'ar' => 'إشعاراتي', 'en' => 'My notifications',
                    'dar' => 'تفعيل الإشعارات على موبايل الشخص نفسه ورؤية ما وصله',
                    'den' => 'Turn notifications on for one\'s own phone and see what they received',
                    'd' => [1, 0, 0],
                ],
            ],
        ],

        'car_images' => [
            'ar' => 'مكتبة صور السيارات', 'en' => 'Car Image Library', 'icon' => '🖼️',
            'perms' => [
                'page.car_images' => [
                    'ar' => 'صفحة مكتبة الصور', 'en' => 'Car Image Library page',
                    'dar' => 'فتح المكتبة — صورة واحدة لكل موديل ولون تظهر تلقائياً على كل سيارة مطابقة',
                    'den' => 'Open the library, where one image per model and colour shows on every matching car',
                    'd' => [1, 0, 0],
                ],
                'car_images.upload' => [
                    'ar' => 'رفع واستبدال الصور', 'en' => 'Upload and replace images',
                    'dar' => 'إضافة صورة لموديل ولون، أو استبدال صورة موجودة',
                    'den' => 'Add an image for a model and colour, or replace an existing one',
                    'd' => [1, 0, 0],
                ],
                'car_images.delete' => [
                    'ar' => 'حذف الصور', 'en' => 'Delete images',
                    'dar' => 'حذف صورة من المكتبة نهائياً',
                    'den' => 'Permanently remove an image from the library',
                    'd' => [1, 0, 0],
                ],
            ],
        ],

        'installments' => [
            'ar' => 'التقسيط وموافقات البنوك', 'en' => 'Installments & Bank Approvals', 'icon' => '🏦',
            'perms' => [
                'page.installments' => [
                    'ar' => 'صفحة التقسيط', 'en' => 'Installments page',
                    'dar' => 'فتح صفحة التقسيط — طلبات موافقة البنوك على تقسيط العملاء',
                    'den' => 'Open the installments page, where bank approval requests for customers live',
                    'd' => [1, 1, 1],
                ],
                'installments.create' => [
                    'ar' => 'إضافة طلب تقسيط', 'en' => 'Create an installment request',
                    'dar' => 'تسجيل طلب جديد لعميل وسيارة، واختيار البنوك ونسبة المقدم لكل بنك',
                    'den' => 'File a new request for a customer and car, picking the banks and each bank\'s down payment',
                    'd' => [1, 1, 1],
                ],
                'installments.decide' => [
                    'ar' => 'قبول أو رفض طلبات البنوك', 'en' => 'Accept or reject bank requests',
                    'dar' => 'الرد على طلب بنك بالقبول أو الرفض مع ملاحظة اختيارية',
                    'den' => 'Answer a bank line with approve or reject, with an optional note',
                    'd' => [1, 1, 0],
                ],
                'installments.view_all' => [
                    'ar' => 'رؤية كل الطلبات', 'en' => 'See everyone\'s requests',
                    'dar' => 'رؤية طلبات كل الموظفين — بدون هذه الصلاحية يرى الموظف طلباته فقط',
                    'den' => 'See every employee\'s requests. Without it, a user only sees their own',
                    'd' => [1, 1, 0],
                ],
                'installments.delete' => [
                    'ar' => 'حذف طلب تقسيط', 'en' => 'Delete an installment request',
                    'dar' => 'حذف الطلب وكل بنوكه نهائياً',
                    'den' => 'Permanently delete a request and all of its bank lines',
                    'd' => [1, 0, 0],
                ],
            ],
        ],

        'features' => [
            'ar' => 'ميزات أخرى', 'en' => 'Other Features', 'icon' => '⚙️',
            'perms' => [
                'stock.amana' => [
                    'ar' => 'الأمانة في تقرير المخزون', 'en' => 'Amana in stock report',
                    'dar' => 'رؤية قسم سيارات الأمانة داخل تقرير المخزون',
                    'den' => 'See the consignment section inside the stock report',
                    'd' => [1, 1, 0],
                ],
                'timeline.amana' => [
                    'ar' => 'الأمانة في رحلة السيارة', 'en' => 'Amana in vehicle timeline',
                    'dar' => 'رؤية سيارات وأحداث الأمانة في صفحة الرحلة',
                    'den' => 'See consignment cars and events in the timeline page',
                    'd' => [1, 1, 0],
                ],
                'reserve.create' => [
                    'ar' => 'حجز السيارة', 'en' => 'Reserve a car',
                    'dar' => 'زر "حجز السيارة" على كارت السيارة — يحجزها بضغطة واحدة بدون إدخال أي بيانات، وتظهر ذهبية في كل الصفحات',
                    'den' => 'The "Reserve" button on a car card — one click, no data entry; the car turns gold everywhere',
                    'd' => [1, 1, 0],
                ],
                'reserve.cancel' => [
                    'ar' => 'إلغاء حجز السيارة', 'en' => 'Cancel a reservation',
                    'dar' => 'زر "إلغاء الحجز" — يرجّع السيارة المحجوزة لحالتها العادية',
                    'den' => 'The "Cancel reservation" button — puts a reserved car back to normal',
                    'd' => [1, 1, 0],
                ],
                'amana.manage' => [
                    'ar' => 'إدارة الأمانة عند البيع', 'en' => 'Manage amana in sales',
                    'dar' => 'إخراج سيارة أمانة أو إغلاقها كبيع من صفحة البيع',
                    'den' => 'Put a car out on consignment or close it as a sale from the sell page',
                    'd' => [1, 1, 0],
                ],
                'qr.manage' => [
                    'ar' => 'أزرار الإدارة في كارت QR', 'en' => 'Manage buttons on QR card',
                    'dar' => 'أزرار تعديل / نقل / بيع / طباعة عند مسح QR السيارة',
                    'den' => 'Edit / transfer / sell / print buttons when scanning a car QR',
                    'd' => [1, 1, 0],
                ],
                'chat.manager_data' => [
                    'ar' => 'بيانات الإدارة في المساعد الذكي', 'en' => 'Manager data in chatbot',
                    'dar' => 'رؤية أسعار التاجر وأرقام المبيعات في المساعد الذكي',
                    'den' => 'See trade prices and sales numbers in the AI assistant',
                    'd' => [1, 1, 0],
                ],
            ],
        ],

    ];
}

/** Built-in defaults as role => [key => bool]. */
function perm_defaults(): array
{
    static $map = null;
    if ($map !== null) return $map;
    $map = ['admin' => [], 'manager' => [], 'sales' => []];
    foreach (perm_catalog() as $group) {
        foreach ($group['perms'] as $key => $p) {
            $map['admin'][$key]   = (bool)$p['d'][0];
            $map['manager'][$key] = (bool)$p['d'][1];
            $map['sales'][$key]   = (bool)$p['d'][2];
        }
    }
    return $map;
}

/** Flat list of every permission key. */
function perm_all_keys(): array
{
    return array_keys(perm_defaults()['admin']);
}

/** Auto-create the override tables (safe to call repeatedly). */
function perm_ensure_tables(PDO $pdo): void
{
    static $done = false;
    if ($done) return;
    $done = true;
    try {
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS role_permissions (
                role       VARCHAR(32)  NOT NULL,
                perm_key   VARCHAR(64)  NOT NULL,
                allowed    TINYINT(1)   NOT NULL DEFAULT 0,
                updated_at TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                PRIMARY KEY (role, perm_key)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
        ");
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS user_permissions (
                user_id    INT          NOT NULL,
                perm_key   VARCHAR(64)  NOT NULL,
                allowed    TINYINT(1)   NOT NULL DEFAULT 0,
                updated_at TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                PRIMARY KEY (user_id, perm_key)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
        ");
        // once: the live activity strip is for everyone now — switch it on for roles saved before
        $mk = $pdo->query("SELECT 1 FROM role_permissions WHERE role = '_sys' AND perm_key = 'mig.activity_all'")->fetchColumn();
        if (!$mk) {
            $pdo->exec("UPDATE role_permissions SET allowed = 1 WHERE perm_key = 'dash.activity'");
            $pdo->exec("INSERT INTO role_permissions (role, perm_key, allowed) VALUES ('_sys', 'mig.activity_all', 1)");
        }
    } catch (Exception $e) {
        // If table creation fails, the site still runs on built-in defaults.
        error_log('permissions: table create failed: ' . $e->getMessage());
    }
}

/** Stored overrides for one role: [key => bool]. */
function perm_role_overrides(PDO $pdo, string $role): array
{
    perm_ensure_tables($pdo);
    $out = [];
    try {
        // newest last, so if a row was ever saved twice the latest choice wins
        try { $stmt = $pdo->prepare("SELECT perm_key, allowed FROM role_permissions WHERE role = ? ORDER BY updated_at, perm_key"); $stmt->execute([$role]); }
        catch (Throwable $e) { $stmt = $pdo->prepare("SELECT perm_key, allowed FROM role_permissions WHERE role = ?"); $stmt->execute([$role]); }
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $r) {
            $out[$r['perm_key']] = (bool)$r['allowed'];
        }
    } catch (Exception $e) {
        error_log('permissions: role read failed: ' . $e->getMessage());
    }
    return $out;
}

/** Stored overrides for one user: [key => bool]. */
function perm_user_overrides(PDO $pdo, int $userId): array
{
    perm_ensure_tables($pdo);
    $out = [];
    try {
        try { $stmt = $pdo->prepare("SELECT perm_key, allowed FROM user_permissions WHERE user_id = ? ORDER BY updated_at, perm_key"); $stmt->execute([$userId]); }
        catch (Throwable $e) { $stmt = $pdo->prepare("SELECT perm_key, allowed FROM user_permissions WHERE user_id = ?"); $stmt->execute([$userId]); }
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $r) {
            $out[$r['perm_key']] = (bool)$r['allowed'];
        }
    } catch (Exception $e) {
        error_log('permissions: user read failed: ' . $e->getMessage());
    }
    return $out;
}

/** Apply the safety locks to a computed permission map. */
function perm_apply_locks(array $eff, string $role): array
{
    foreach (perm_catalog() as $group) {
        foreach ($group['perms'] as $key => $p) {
            $lock = $p['locked'] ?? '';
            if ($lock === 'all' || ($lock === 'admin' && $role === 'admin')) {
                $eff[$key] = true;
            }
        }
    }
    return $eff;
}

/** Effective permissions for any user: default → role override → user override → locks. */
/**
 * A button on the car card opens a page: allowing the button must also let the
 * person use that page, or the button just sends them back to the dashboard.
 *   button => [pages it opens]
 */
function perm_button_pages(): array
{
    return [
        'dash.btn_edit'      => ['page.edit_vehicle'],
        'dash.btn_transfer'  => ['page.transfer_vehicle'],
        'dash.btn_sell'      => ['page.sold_vehicle'],
        'dash.amana_actions' => ['page.sold_vehicle', 'page.consignment_return'],
    ];
}

/** The other way round: the card button that belongs to each page. */
function perm_page_buttons(): array
{
    return [
        'page.edit_vehicle'        => 'dash.btn_edit',
        'page.transfer_vehicle'    => 'dash.btn_transfer',
        'page.sold_vehicle'        => 'dash.btn_sell',
        'page.consignment_return'  => 'dash.amana_actions',
    ];
}

/**
 * What every feature needs in order to work: allowing a feature also allows these
 * (a button needs the page it opens, a page's tools need the page itself).
 *   key => [keys it needs]
 * Card buttons (perm_button_pages) are included. Used by: perm_explain(), both save
 * handlers in permissions_admin.php, and the auto-toggle script on that page.
 */
function perm_requires(): array
{
    static $cache = null;
    if ($cache !== null) return $cache;
    $req = perm_button_pages();
    $add = function (array $keys, string $needs) use (&$req) {
        foreach ($keys as $k) $req[$k] = array_values(array_unique(array_merge($req[$k] ?? [], [$needs])));
    };
    $add(['dash.amana_actions'], 'dash.amana_section');
    $add(['dash.wa_customer_price'], 'dash.wa_customer');
    $add(['sold.revert', 'sold.edit', 'sold.finance_section'], 'page.sold_inventory');
    $add(['page.add_user', 'page.edit_user', 'page.reset_user_password', 'action.toggle_user', 'page.user_activity'], 'page.users');
    $add(['prices.edit', 'prices.trade_price'], 'page.prices');
    $add(['ads.create', 'ads.close', 'ads.cost', 'ads.platforms'], 'page.ads');
    $add(['car_images.upload', 'car_images.delete'], 'page.car_images');
    $add(['installments.create', 'installments.decide', 'installments.view_all', 'installments.delete'], 'page.installments');
    $add(['finance.create', 'finance.edit_commission', 'finance.tick', 'finance.done', 'finance.license_date', 'finance.delete', 'finance.banks'], 'page.finance');
    $keys = array_flip(perm_all_keys());
    foreach ($req as $k => $needs) {                       // never point at a key that is not in the catalog
        $req[$k] = array_values(array_filter($needs, fn($n) => isset($keys[$n])));
        if (!isset($keys[$k]) || !$req[$k]) unset($req[$k]);
    }
    return $cache = $req;
}

/**
 * Apply one layer of overrides ($ov) onto the result, with its links:
 * a key allowed in this layer also allows what it needs, and a card-button page allowed in
 * this layer also shows its button — unless this same layer set that other key on purpose.
 * $src/$via record WHY each key ended up as it is (shown on the permission page).
 */
function perm_layer(array &$eff, array &$src, array &$via, array $ov, string $name): void
{
    foreach ($ov as $k => $v) {
        if (!array_key_exists($k, $eff)) continue;          // a key no longer in the catalog: ignored
        $eff[$k] = (bool)$v; $src[$k] = $name; $via[$k] = '';
    }
    $links = perm_requires();
    foreach (perm_page_buttons() as $pg => $btn) $links[$pg] = array_merge($links[$pg] ?? [], [$btn]);
    foreach ($links as $k => $needs) {
        if (empty($ov[$k]) || !array_key_exists($k, $eff)) continue;
        foreach ($needs as $n) {
            if (array_key_exists($n, $ov) || !array_key_exists($n, $eff) || $eff[$n]) continue;
            $eff[$n] = true; $src[$n] = $name . '_link'; $via[$n] = $k;
        }
    }
}

/**
 * The full answer for one person (or a role, with $userId = 0): every key → allowed?, and why.
 *   ['eff' => [key => bool], 'src' => [key => default|role|role_link|user|user_link|lock], 'via' => [key => the key that pulled it in]]
 * Order: built-in default → role override (+ its links) → user override (+ its links) → safety locks.
 */
function perm_explain(PDO $pdo, int $userId, string $role): array
{
    $defaults = perm_defaults();
    $eff = $defaults[$role] ?? $defaults['sales'];   // unknown role = safest defaults
    $src = array_fill_keys(array_keys($eff), 'default');
    $via = array_fill_keys(array_keys($eff), '');
    perm_layer($eff, $src, $via, perm_role_overrides($pdo, $role), 'role');
    if ($userId > 0) perm_layer($eff, $src, $via, perm_user_overrides($pdo, $userId), 'user');
    $locked = perm_apply_locks($eff, $role);
    foreach (array_keys($locked) as $k) if (perm_key_locked($k, $role)) { $src[$k] = 'lock'; $via[$k] = ''; }
    return ['eff' => $locked, 'src' => $src, 'via' => $via];
}

/** Is this key locked (always allowed) for this role? */
function perm_key_locked(string $key, string $role): bool
{
    static $locks = null;
    if ($locks === null) {
        $locks = [];
        foreach (perm_catalog() as $g) foreach ($g['perms'] as $k => $p) if (!empty($p['locked'])) $locks[$k] = $p['locked'];
    }
    $l = $locks[$key] ?? '';
    return $l === 'all' || ($l === 'admin' && $role === 'admin');
}

function perm_effective(PDO $pdo, int $userId, string $role): array
{
    return perm_explain($pdo, $userId, $role)['eff'];
}

/** Effective permissions for a role WITHOUT user overrides (used by the admin UI). */
function perm_effective_role(PDO $pdo, string $role): array
{
    return perm_explain($pdo, 0, $role)['eff'];
}

/** Change log of the permission page (who changed what, when). Auto-created. */
function perm_audit_ensure(PDO $pdo): bool
{
    static $ok = null;
    if ($ok !== null) return $ok;
    try {
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS perm_audit (
                id          INT AUTO_INCREMENT PRIMARY KEY,
                at          TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
                by_user     VARCHAR(255) NOT NULL,
                action      VARCHAR(20)  NOT NULL,
                target_type VARCHAR(10)  NOT NULL,
                target      VARCHAR(64)  NOT NULL,
                target_name VARCHAR(255) NOT NULL DEFAULT '',
                perm_key    VARCHAR(64)  NOT NULL DEFAULT '',
                old_value   VARCHAR(20)  NULL,
                new_value   VARCHAR(20)  NULL,
                INDEX idx_at (at)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
        ");
        return $ok = true;
    } catch (Throwable $e) {
        error_log('permissions: audit table failed: ' . $e->getMessage());
        return $ok = false;
    }
}

/** Write audit lines: $changes = [key => [old, new]]. Never breaks the save. */
function perm_audit_write(PDO $pdo, string $by, string $action, string $type, string $target, string $targetName, array $changes): void
{
    if (!perm_audit_ensure($pdo)) return;
    try {
        $ins = $pdo->prepare("INSERT INTO perm_audit (by_user, action, target_type, target, target_name, perm_key, old_value, new_value) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
        if (!$changes) { $ins->execute([$by, $action, $type, $target, $targetName, '', null, null]); return; }
        foreach ($changes as $k => [$old, $new]) $ins->execute([$by, $action, $type, $target, $targetName, $k, $old, $new]);
    } catch (Throwable $e) {
        error_log('permissions: audit write failed: ' . $e->getMessage());
    }
}

/**
 * What every person concerned by a save can do, taken before and after it:
 *   perm_snapshot($pdo, 'manager')  → every active user of that role
 *   perm_snapshot($pdo, '', 12)     → that one user
 * Returns [user id => ['u' => username, 'r' => role, 'eff' => [key => bool]]].
 */
function perm_snapshot(PDO $pdo, string $role = '', int $userId = 0): array
{
    $out = [];
    try {
        if ($userId > 0) { $st = $pdo->prepare("SELECT id, username, role FROM users WHERE id = ?"); $st->execute([$userId]); }
        else             { $st = $pdo->prepare("SELECT id, username, role FROM users WHERE role = ? AND active = 1"); $st->execute([$role]); }
        foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $u) {
            $out[(int)$u['id']] = ['u' => (string)$u['username'], 'r' => (string)$u['role'], 'eff' => perm_effective($pdo, (int)$u['id'], (string)$u['role'])];
        }
    } catch (Throwable $e) {
        error_log('permissions: snapshot failed: ' . $e->getMessage());
    }
    return $out;
}

/**
 * After a save on the permissions page, tell the people concerned (phone + inbox + in-app popup):
 *   • each person whose permissions really changed → 'perm_mine' with their own list (allowed / no longer allowed)
 *   • the admins → 'perm_changed' with a summary; an admin who already got their own list is not told twice
 * Who receives each one can be changed on notifications_admin.php (🛡️ Security).
 *   $target  = ['role' => …, 'user' => username, 'user_id' => …]
 *   $roleChg = for a role: [key => [old, new]] of the role itself (told to the admins even if nobody is in that role)
 * Returns the usernames told (shown in the confirmation). Never breaks the save.
 */
function perm_notify_change(PDO $pdo, string $actor, string $type, array $target, array $before, array $after,
                            array $roleChg = [], string $how = 'save', string $from = ''): array
{
    try {
        require_once __DIR__ . '/push_helpers.php';
        if (!function_exists('notify_event')) return [];
        $keys = perm_all_keys();
        $diff = [];        // user id => [username, on keys, off keys]
        foreach ($after as $id => $a) {
            $b = $before[$id]['eff'] ?? null;
            if ($b === null) continue;
            $on = $off = [];
            foreach ($keys as $k) {
                $was = !empty($b[$k]); $now = !empty($a['eff'][$k]);
                if ($was !== $now) { if ($now) $on[] = $k; else $off[] = $k; }
            }
            if ($on || $off) $diff[(int)$id] = [$a['u'], $on, $off];
        }
        if (!$diff && !$roleChg) return [];

        $users = [];
        foreach ($pdo->query("SELECT id, username, role FROM users WHERE active = 1") as $u) $users[(int)$u['id']] = $u;
        $base = ['actor' => $actor, 'target' => $type, 'role' => (string)($target['role'] ?? ''), 'user' => (string)($target['user'] ?? ''),
                 'user_id' => (int)($target['user_id'] ?? 0), 'how' => $how, 'from' => $from, 'self_too' => true];
        $rules = notify_rules($pdo);

        // 1) each person: their own changes
        $mine = $rules['perm_mine'] ?? ['on' => false, 'owner' => false, 'minus' => []];
        $told = [];
        foreach ($diff as $id => [$u, $on, $off]) {
            notify_event($pdo, 'perm_mine', $base + ['owners' => [$u], 'on' => $on, 'off' => $off]);
            if ($mine['on'] && $mine['owner'] && isset($users[$id]) && !in_array($id, $mine['minus'], true)) $told[] = $u;
        }

        // 2) the admins: one summary — a role: what changed in the role + who it touched; a person: their change
        if ($type === 'role') {
            $on = $off = [];
            foreach ($roleChg as $k => [, $new]) { if ($new === 'allow') $on[] = $k; else $off[] = $k; }
            if (!$on && !$off) foreach ($diff as [, $o, $f]) { $on = array_merge($on, $o); $off = array_merge($off, $f); }
            $sum = ['on' => array_values(array_unique($on)), 'off' => array_values(array_unique($off)), 'affects' => array_values(array_column($diff, 0))];
        } else {
            $first = reset($diff);
            $sum = ['on' => $first[1], 'off' => $first[2]];
        }
        notify_event($pdo, 'perm_changed', $base + $sum + ['skip' => $told]);

        $adm = $rules['perm_changed'] ?? ['on' => false];
        if ($adm['on']) {
            foreach ($users as $id => $u) {
                $in = (in_array($u['role'], $adm['roles'], true) || in_array($id, $adm['plus'], true)) && !in_array($id, $adm['minus'], true);
                if ($in && !in_array($u['username'], $told, true)) $told[] = (string)$u['username'];
            }
        }
        return $told;
    } catch (Throwable $e) {
        error_log('permissions: notify failed: ' . $e->getMessage());
        return [];
    }
}

/** Permission check for the CURRENTLY LOGGED-IN user. */
function can(string $key): bool
{
    global $pdo;
    static $cache = null;
    if (!isset($_SESSION['user_id']) || !isset($pdo)) return false;
    if ($cache === null) {
        $cache = perm_effective($pdo, (int)$_SESSION['user_id'], (string)($_SESSION['role'] ?? 'sales'));
    }
    return !empty($cache[$key]);
}

/** Gate a whole page: redirect to the dashboard if the permission is missing. */
function perm_require(string $key): void
{
    if (can($key)) return;
    $lang = $_GET['lang'] ?? 'ar';
    if (!in_array($lang, ['ar', 'en'], true)) $lang = 'ar';
    header('Location: dashboard.php?lang=' . $lang . '&denied=1');
    exit;
}
