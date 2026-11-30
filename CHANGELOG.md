# Changelog / পরিবর্তন তালিকা

Each entry is written in English first, then in Bangla.
প্রতিটি পরিবর্তন প্রথমে ইংরেজিতে, তারপর বাংলায় লেখা হয়েছে।

## 2026-12-01

### English

#### Changed
- One button system across every page and dialog:
  - Same shape and one colour palette, tied to the accent colour.
  - Form actions: Save / Payment use the accent colour, while Reset / Cancel are a neutral outline.
  - Panel-header buttons without a colour are white "ghost" buttons.
  - Helper buttons beside fields (Add New, Add Category) are soft accent buttons.
- Top bar: MIS Reports, Settings, Contact and the user menu are pills with even gaps, vertically centred. MIS Reports is highlighted.
- Accounting entry forms (vendor payment, expenditure, loan, balance transfer, sales adjustment, account head and others) form one clean column:
  - equal-width fields and right-aligned labels;
  - the Add New / Add Category button beside its field;
  - read-only values such as Current Outstanding in a value box;
  - 10px row spacing.
- Filter forms: every control is 30px high on one line, and the invoice / date inputs and search button form one joined control.
- A field followed by its button (for example customer + Add New) is one joined control of the same height.
- The file-upload picker has the same 30px height, with its button joined.
- One field size everywhere: every dropdown, text field and searchable field is 30px high with 13px text, on pages and in dialogs. The exceptions are the small inline table inputs and the large POS search.
- Payment-method dropdowns (Cash / Bank / Mobile) are shown as one-click tabs. The real select still holds the value and runs the page's own change logic.
- Table action buttons in a row (Process, edit, delete, print, view …) form one joined group on a single line: white buttons with coloured icons.
- Pagination is one joined group of buttons, with the current page in the accent colour.
- Buttons have 2px corners everywhere. Solid buttons have a border the same colour as their fill, and header buttons have even gaps.
- Payment box:
  - every row, field and button uses a 2px radius;
  - fields inside a row sit flush;
  - the Receivable row is an accent bar with a readable label.
- Medicine POS:
  - the item-entry row fills the full width;
  - the empty band under it is gone;
  - POS PRINT / SAVE sit at the right edge of the action bar.
- Report section headers (Sales Summary and others) sit flush on their tables. The filter group has even padding, with a gap between its rows.
- Payment-method tabs start on Cash when nothing is chosen yet. Existing values, for example when editing a saved record, are kept.
- A form's bottom action bar (Save …), when it is the last thing in its panel, is the panel's footer: it runs edge to edge with no side gaps.
  - This now works on every page, however deeply the template nests the form.
- Customer Payment Receive is rearranged into a balanced two-column layout (Created Date | Invoice Mode, Customer | Current Outstanding, Method | Amount, Remark | SMS Alert).
- Accounting module entry forms use the same grid:
  - side-by-side forms have two columns;
  - forms with labels on top have three columns, with remark and address boxes across the full width.

  Forms with item tables, repeatable rows (Double Entry Journal) and filter forms keep their own layout.
- Compact spacing:
  - Sections inside a panel are one even step apart. The blank spacer lines (`<div class="clearfix">&nbsp;</div>`) no longer add space.
  - Sub-panel headers are 34px.
  - Table cells holding form fields have small padding, with every field centred on one line.
- The theme paint-brush button sits at the bottom-left, so it never covers a form's Save button.
- The file-upload picker fills the full width of its column, with the "Select File" button attached at the right.
- A field followed by its button in the same box (for example Amount + Add on Cash Reconciliation) sits on one joined line instead of wrapping the button below.
- The collapsed sidebar's pop-out menu is as wide as its longest item, so names like "Application Testimonial" stay on one line.
- New login page (`templates/User/Security/login.html.twig`, `public/assets/css/login-modern.css`). It's one card:
  - a blue brand panel with the logo, a tagline and the main modules;
  - the sign-in form with labelled fields, "Remember me" and a full-width Login button.

  The form action, CSRF token and field names are unchanged.

#### Fixed
- Petty Cash → New (and Employee Transaction → New) no longer hide the top bar and sidebar. Their `print.css` now applies only when printing.
- The Medicine POS page no longer scrolls sideways: an over-wide checkbox and the action bar were wider than the window.
- Checkboxes no longer show the old red "uniform" frame; the real checkbox is shown in the accent colour.
- The search button beside a field (for example the patient invoice search) is now the same height as the field and joined to it.
- Two CSS rules written with an invalid `:is(> …)` selector were silently ignored by browsers; they are rewritten.
- Pages no longer show an extra vertical scrollbar when their content fits the window. Two causes were fixed:
  - the layout reserved 32px for a footer that doesn't exist;
  - the old Metronic script set the page's minimum height to the full window, ignoring the top bar.
- The Business invoice page no longer scrolls sideways: the item-entry bar's padding was added on top of its full width.
- The customer search box is the same 30px height as other fields: its extra outer border was removed.
- Accounting → Account Customer → New no longer returns a 500 error. The template showed Email and Location fields that the form type doesn't define (the old app's form is the same), and strict Twig stopped on them. They now show only if the form defines them.

### বাংলা

#### পরিবর্তন
- সব পেজ ও ডায়ালগে একই বাটন সিস্টেম:
  - একই আকার ও অ্যাকসেন্ট রঙের সাথে মিল রেখে একটিই রঙের প্যালেট।
  - ফর্মের অ্যাকশনে Save / Payment অ্যাকসেন্ট রঙে, Reset / Cancel সাধারণ আউটলাইনে।
  - প্যানেল হেডারের রঙহীন বাটন সাদা "ghost" বাটন।
  - ফিল্ডের পাশের সহায়ক বাটন (Add New, Add Category) হালকা অ্যাকসেন্ট রঙে।
- টপ বার: MIS Reports, Settings, Contact ও ইউজার মেনু সমান ফাঁকে, মাঝ বরাবর পিল আকারে; MIS Reports হাইলাইট করা।
- অ্যাকাউন্টিংয়ের এন্ট্রি ফর্ম (ভেন্ডর পেমেন্ট, খরচ, লোন, ব্যালেন্স ট্রান্সফার, সেলস অ্যাডজাস্টমেন্ট, অ্যাকাউন্ট হেড ইত্যাদি) এক পরিষ্কার কলামে:
  - সমান প্রস্থের ফিল্ড ও ডানে সাজানো লেবেল;
  - Add New / Add Category বাটন তার ফিল্ডের পাশে;
  - Current Outstanding-এর মতো শুধু-দেখার মান একটি বক্সে;
  - সারির মাঝে ১০px ফাঁক।
- ফিল্টার ফর্ম: সব কন্ট্রোল ৩০px উচ্চতায় এক লাইনে; ইনভয়েস / তারিখের ইনপুট ও সার্চ বাটন একসাথে এক বক্সে।
- কোনো ফিল্ড ও তার বাটন (যেমন কাস্টমার + Add New) একই উচ্চতায় একসাথে এক বক্সে।
- ফাইল আপলোড বক্স একই ৩০px উচ্চতায়, বাটন সংযুক্ত।
- সব জায়গায় একই ফিল্ড সাইজ: পেজ ও ডায়ালগে সব ড্রপডাউন, টেক্সট ফিল্ড ও সার্চযোগ্য ফিল্ড ৩০px উচ্চতায় ও ১৩px লেখায়। ব্যতিক্রম শুধু টেবিলের ছোট ইনলাইন ইনপুট ও বড় POS সার্চ।
- পেমেন্ট মেথড ড্রপডাউন (Cash / Bank / Mobile) এখন এক ক্লিকের ট্যাব। আসল select-এ মান থাকে এবং পেজের নিজস্ব change লজিক আগের মতোই চলে।
- টেবিলের সারির অ্যাকশন বাটনগুলো (Process, edit, delete, print, view …) এক লাইনে একসাথে এক গ্রুপে: সাদা বাটন, রঙিন আইকন।
- পেজিনেশন একসাথে এক বাটন গ্রুপে, বর্তমান পেজ অ্যাকসেন্ট রঙে।
- সব জায়গায় বাটনের কোণা ২px। সলিড বাটনের বর্ডার তার রঙেরই, হেডারের বাটনগুলোর মাঝে সমান ফাঁক।
- পেমেন্ট বক্স:
  - প্রতিটি সারি, ফিল্ড ও বাটন ২px রেডিয়াসে;
  - সারির ভিতরের ফিল্ড সমান্তরালে বসানো;
  - Receivable সারি অ্যাকসেন্ট বারে, লেবেল পড়া যায়।
- মেডিসিন POS:
  - আইটেম-এন্ট্রি সারি পুরো প্রস্থে;
  - নিচের ফাঁকা অংশ সরানো হয়েছে;
  - POS PRINT / SAVE অ্যাকশন বারের ডান প্রান্তে।
- রিপোর্টের সেকশন হেডার (Sales Summary ইত্যাদি) টেবিলের সাথে লাগানো। ফিল্টার গ্রুপে উপরে-নিচে সমান প্যাডিং ও সারির মাঝে ফাঁক।
- পেমেন্ট মেথড ট্যাবে কিছু বাছাই না থাকলে ডিফল্ট Cash নির্বাচিত হয়। আগে থেকে থাকা মান (যেমন সেভ করা রেকর্ড এডিটের সময়) অপরিবর্তিত থাকে।
- ফর্মের নিচের অ্যাকশন বার (Save …) প্যানেলের শেষ অংশ হলে প্যানেলের ফুটার হিসেবে বাম থেকে ডান প্রান্ত পর্যন্ত বিস্তৃত, পাশে কোনো ফাঁক নেই।
  - টেমপ্লেটে ফর্ম যত গভীরেই থাকুক, এটি এখন সব পেজে কাজ করে।
- Customer Payment Receive ফর্ম এখন সুষম দুই কলামে সাজানো (Created Date | Invoice Mode, Customer | Current Outstanding, Method | Amount, Remark | SMS Alert)।
- অ্যাকাউন্টিং মডিউলের এন্ট্রি ফর্মগুলো একই গ্রিডে:
  - পাশাপাশি লেবেলের ফর্ম দুই কলামে;
  - উপরে লেবেলের ফর্ম তিন কলামে, রিমার্ক ও ঠিকানার বক্স পুরো প্রস্থে।

  আইটেম টেবিল, পুনরাবৃত্ত সারি (Double Entry Journal) ও ফিল্টার ফর্ম নিজস্ব লেআউটে থাকে।
- কমপ্যাক্ট স্পেসিং:
  - প্যানেলের ভিতরের সেকশনগুলোর মাঝে সমান এক ধাপ ফাঁক। ফাঁকা স্পেসার লাইন (`<div class="clearfix">&nbsp;</div>`) আর জায়গা নেয় না।
  - সাব-প্যানেলের হেডার ৩৪px।
  - ফর্ম ফিল্ডসহ টেবিলের ঘরে ছোট প্যাডিং, সব ফিল্ড এক লাইনে মাঝ বরাবর।
- থিমের পেইন্ট-ব্রাশ বাটন এখন নিচে বামে, তাই ফর্মের Save বাটন ঢাকা পড়ে না।
- ফাইল আপলোড বক্স তার কলামের পুরো প্রস্থে, "Select File" বাটন ডান পাশে সংযুক্ত।
- একই বক্সে থাকা ফিল্ড ও তার বাটন (যেমন Cash Reconciliation-এ Amount + Add) এখন এক লাইনে একসাথে লাগানো, বাটন আর নিচে নামে না।
- ছোট সাইডবারের পপ-আউট মেনু তার সবচেয়ে লম্বা আইটেমের সমান চওড়া, তাই "Application Testimonial"-এর মতো নাম এক লাইনেই থাকে।
- নতুন লগইন পেজ (`templates/User/Security/login.html.twig`, `public/assets/css/login-modern.css`)। একটি কার্ডে:
  - নীল ব্র্যান্ড প্যানেলে লোগো, ট্যাগলাইন ও প্রধান মডিউল;
  - সাইন-ইন ফর্মে লেবেলসহ ফিল্ড, "Remember me" ও পুরো প্রস্থের Login বাটন।

  ফর্মের অ্যাকশন, CSRF টোকেন ও ফিল্ডের নাম অপরিবর্তিত।

#### সংশোধন
- Petty Cash → New (এবং Employee Transaction → New) পেজে আর টপ বার ও সাইডবার লুকিয়ে যায় না; এদের `print.css` এখন শুধু প্রিন্টের সময় প্রয়োগ হয়।
- মেডিসিন POS পেজ আর পাশে স্ক্রল হয় না; একটি অতিরিক্ত চওড়া চেকবক্স ও অ্যাকশন বার উইন্ডোর চেয়ে চওড়া ছিল।
- চেকবক্সে আর পুরনো লাল "uniform" ফ্রেম নেই; আসল চেকবক্স অ্যাকসেন্ট রঙে দেখায়।
- ফিল্ডের পাশের সার্চ বাটন (যেমন পেশেন্ট ইনভয়েস সার্চ) এখন ফিল্ডের সমান উচ্চতায় ও একসাথে লাগানো।
- অবৈধ `:is(> …)` সিলেক্টরে লেখা দুটি CSS রুল ব্রাউজার চুপচাপ উপেক্ষা করছিল; সেগুলো ঠিক করে লেখা হয়েছে।
- কনটেন্ট উইন্ডোতে এঁটে গেলে পেজে আর অতিরিক্ত ভার্টিক্যাল স্ক্রলবার আসে না। দুটি কারণ ঠিক করা হয়েছে:
  - লেআউট এমন একটি ফুটারের জন্য ৩২px জায়গা রাখছিল যা নেই;
  - পুরনো Metronic স্ক্রিপ্ট টপ বার বাদ না দিয়ে পেজের ন্যূনতম উচ্চতা পুরো উইন্ডোর সমান করছিল।
- বিজনেস ইনভয়েস পেজ আর পাশে স্ক্রল হয় না; আইটেম-এন্ট্রি বারের প্যাডিং তার পুরো প্রস্থের উপর যোগ হচ্ছিল।
- কাস্টমার সার্চ বক্স অন্য ফিল্ডের মতো ৩০px উচ্চতায়; এর অতিরিক্ত বাইরের বর্ডার সরানো হয়েছে।
- Accounting → Account Customer → New পেজে আর 500 ত্রুটি আসে না। টেমপ্লেটে এমন Email ও Location ফিল্ড ছিল যা ফর্ম টাইপে নেই (পুরনো অ্যাপের ফর্মও একই), আর কঠোর Twig সেখানে থেমে যাচ্ছিল। এখন ফর্মে থাকলেই কেবল দেখায়।

## 2026-11-30

### English

#### Added
- A modern, colour-switchable admin theme over the old Metronic look, applied to every admin page: top bar, sidebar, panels, tables, tabs, buttons and form fields (`public/assets/css/theme-modern.css`).
- A paint-brush panel (`public/assets/js/theme-switcher.js`) lets each user choose:
  - a style (Colourful / Minimal);
  - an accent colour (8 choices);
  - a light, dark or coloured top bar and sidebar.

  The choice is saved in the browser and applied before the page draws.
- The barcode library is bundled in `lib/barcode` (its old package source is gone), so invoice barcodes work again.

#### Changed
- The page title and breadcrumb share one compact line on all pages, including about 380 templates whose title class was renamed.
- Spacing is compact everywhere: 28px fields and 4px gaps between filter rows.
  - Dropdowns: every one (native and select2) shows the same thin chevron in the same place.
  - Search: global search and patient search form one panel, and the filter form is its own amber group.
  - Status tabs: they sit in the panel header bar, each tab's count has its own colour, and the panel title and buttons are centred on one line.
  - Collapsed sidebar: a 64px column with centred icons and a solid fly-out menu.
- Hospital dashboard restyled: OPD / Visit / IPD overview cards, quick-action buttons, Today Overview cells, stat cards and shortcut tiles.
- "Add Diagnostic" (Patient Information) dialog (`templates/Hospital/Invoice/diagnostic.html.twig`):
  - plain white and full window height, with no outer frame;
  - the add-item row sits over the table, and the payment box starts at the top on the right;
  - Save is inside the payment box and remarks sit under the table;
  - each field and its button are joined into one box;
  - every row shares one left/right edge.
- "Doctor Visit" dialog (`templates/Hospital/Prescription/appointment.html.twig`) uses the same layout:
  - the patient search fills the header bar;
  - remarks sit under the fields;
  - Save and Print sit side by side inside the right box;
  - the old blue and red blocks are gone.
- Hospital dashboard quick-action buttons form one even row inside a card: same width, centred icons and labels.
- The shared invoice / purchase layout used by Business, Medicine, Accounting, Inventory, Restaurant, Hospital, Pos, DoctorPrescription and Customer now follows the theme:
  - a light item-entry bar;
  - a white payment box with label-left / field-right rows, and soft green Outstanding and soft red Due rows;
  - thin-bordered inline inputs;
  - a joined customer field and button;
  - the Save / Reset bar inside the panel.
- Medicine purchase vendor bar, Restaurant payment labels and product search, grey form section headings, sortable-list headers and `<thead>` colour classes follow the theme.

#### Fixed
- Edit (PUT) and delete forms submit again: HTTP method override is enabled.
- Uploads (logo and others) are saved under `public/uploads` instead of a folder outside the project.
- The select2 customer search on invoices works again: the missing `END` was added to the query, and the search text is now passed as a parameter.
- Stock history pages no longer crash on an unbalanced bracket in `COALESCE` queries.
- The stock create/edit forms pass the `option` that StockType expects.
- Labels and inputs on the business purchase entry row line up.
- 18 forms were passed options their form type did not define and crashed; each now passes the right ones. The hospital Particular form uses `HmsCategory`.
- Hospital print template names were fixed (`:` → `/`).
- The hospital Manage Particular list (`/hms/particular/`) no longer returns a 500 error. Its "Account Head" column read a `serviceType` property that the entity does not have; it now shows the account head's name, or "---" when none is set.

### বাংলা

#### সংযোজন
- সব অ্যাডমিন পেজে পুরনো Metronic লুকের উপর আধুনিক, রঙ পরিবর্তনযোগ্য থিম: টপ বার, সাইডবার, প্যানেল, টেবিল, ট্যাব, বাটন ও ফর্ম ফিল্ড (`public/assets/css/theme-modern.css`)।
- পেইন্ট-ব্রাশ প্যানেল (`public/assets/js/theme-switcher.js`) থেকে প্রত্যেক ব্যবহারকারী বেছে নিতে পারেন:
  - স্টাইল (Colourful / Minimal);
  - অ্যাকসেন্ট রঙ (৮টি);
  - টপ বার ও সাইডবার লাইট, ডার্ক বা রঙিন।

  পছন্দ ব্রাউজারে সেভ থাকে এবং পেজ দেখানোর আগেই প্রয়োগ হয়।
- বারকোড লাইব্রেরি `lib/barcode`-এ যোগ করা হয়েছে (পুরনো প্যাকেজ সোর্স আর নেই), তাই ইনভয়েসের বারকোড আবার কাজ করে।

#### পরিবর্তন
- সব পেজে পেজের শিরোনাম ও ব্রেডক্রাম্ব এক লাইনে; প্রায় ৩৮০টি টেমপ্লেট যাদের টাইটেল ক্লাসের নাম ভিন্ন, সেগুলোও অন্তর্ভুক্ত।
- সব জায়গায় কমপ্যাক্ট স্পেসিং: ২৮px ফিল্ড, ফিল্টার সারির মাঝে ৪px ফাঁক।
  - ড্রপডাউন: সব ড্রপডাউনে (সাধারণ ও select2) একই পাতলা তীর চিহ্ন, একই জায়গায়।
  - সার্চ: গ্লোবাল সার্চ ও পেশেন্ট সার্চ এক প্যানেলে, ফিল্টার ফর্ম আলাদা অ্যাম্বার গ্রুপে।
  - স্ট্যাটাস ট্যাব: প্যানেলের হেডারে, প্রতিটি ট্যাবের সংখ্যা আলাদা রঙে, প্যানেলের শিরোনাম ও বাটন এক লাইনে মাঝ বরাবর।
  - ছোট সাইডবার: ৬৪px কলাম, মাঝ বরাবর আইকন ও সলিড ফ্লাই-আউট মেনু।
- হাসপাতাল ড্যাশবোর্ড নতুন ডিজাইনে: OPD / Visit / IPD ওভারভিউ কার্ড, অ্যাকশন বাটন, Today Overview ঘর, স্ট্যাট কার্ড ও শর্টকাট টাইল।
- "Add Diagnostic" (Patient Information) ডায়ালগ (`templates/Hospital/Invoice/diagnostic.html.twig`):
  - পুরো সাদা ও পূর্ণ উচ্চতার, বাইরের ফ্রেম নেই;
  - আইটেম যোগের সারি টেবিলের উপরে, পেমেন্ট বক্স ডানে একদম উপর থেকে;
  - Save বাটন পেমেন্ট বক্সের ভিতরে, Remarks টেবিলের নিচে;
  - প্রতিটি ফিল্ড ও তার বাটন একসাথে এক বক্সে;
  - সব সারি একই বাম/ডান লাইনে।
- "Doctor Visit" ডায়ালগ (`templates/Hospital/Prescription/appointment.html.twig`) একই লেআউটে:
  - পেশেন্ট সার্চ হেডার বার জুড়ে;
  - Remarks ফিল্ডগুলোর নিচে;
  - Save ও Print ডান বক্সের ভিতরে পাশাপাশি;
  - পুরনো নীল ও লাল ব্লক সরানো হয়েছে।
- হাসপাতাল ড্যাশবোর্ডের অ্যাকশন বাটনগুলো একটি কার্ডের ভিতরে সমান এক সারিতে: একই প্রস্থ, আইকন ও লেখা মাঝ বরাবর।
- Business, Medicine, Accounting, Inventory, Restaurant, Hospital, Pos, DoctorPrescription ও Customer মডিউলের সাধারণ ইনভয়েস / পারচেজ লেআউট এখন থিম অনুযায়ী:
  - হালকা আইটেম-এন্ট্রি বার;
  - সাদা পেমেন্ট বক্স, প্রতিটি সারিতে বামে লেবেল ও ডানে ফিল্ড, Outstanding হালকা সবুজ ও Due হালকা লাল সারিতে;
  - পাতলা বর্ডারের ইনলাইন ইনপুট;
  - কাস্টমার ফিল্ড ও বাটন একসাথে এক বক্সে;
  - Save / Reset বার প্যানেলের ভিতরে।
- Medicine পারচেজের ভেন্ডর বার, Restaurant-এর পেমেন্ট লেবেল ও প্রোডাক্ট সার্চ, ফর্মের ধূসর সেকশন হেডিং, সর্টেবল লিস্টের হেডার ও `<thead>` রঙের ক্লাস থিম অনুযায়ী।

#### সংশোধন
- এডিট (PUT) ও ডিলিট ফর্ম আবার সাবমিট হয়: HTTP মেথড ওভাররাইড চালু করা হয়েছে।
- লোগো ও অন্যান্য আপলোড এখন প্রজেক্টের বাইরের ফোল্ডারে নয়, `public/uploads`-এ সেভ হয়।
- ইনভয়েসে select2 কাস্টমার সার্চ আবার কাজ করে: কোয়েরিতে বাদ পড়া `END` যোগ করা হয়েছে, আর সার্চের লেখা এখন প্যারামিটার হিসেবে পাঠানো হয়।
- `COALESCE` কোয়েরিতে অতিরিক্ত ব্র্যাকেটের কারণে স্টক হিস্ট্রি পেজ আর ক্র্যাশ করে না।
- স্টক তৈরি/এডিট ফর্ম এখন StockType-এর প্রত্যাশিত `option` পাঠায়।
- বিজনেস পারচেজ এন্ট্রির সারিতে লেবেল ও ইনপুট এক লাইনে।
- ১৮টি ফর্মে এমন অপশন পাঠানো হচ্ছিল যা ফর্ম টাইপে নেই, ফলে ক্র্যাশ করত; এখন প্রতিটি ফর্ম সঠিক অপশন পায়। হাসপাতালের Particular ফর্ম `HmsCategory` ব্যবহার করে।
- হাসপাতালের প্রিন্ট টেমপ্লেটের নাম ঠিক করা হয়েছে (`:` → `/`)।
- হাসপাতালের Manage Particular তালিকা (`/hms/particular/`) এখন আর 500 ত্রুটি দেখায় না। এর "Account Head" কলাম এমন একটি `serviceType` প্রপার্টি পড়ছিল যা এনটিটিতে নেই; এখন অ্যাকাউন্ট হেডের নাম দেখায়, আর না থাকলে "---"।

## 2026-11-25

### English

#### Fixed
- `assets:install` no longer deletes the committed files in `public/bundles`. `--no-cleanup` is now set in the Composer auto-scripts, `docker/build.sh` and `bin/build.sh`.

#### Added
- `bin/build.sh`, the local build script, and its template `bin/build.sh.dist`. It dumps the JS routes, installs assets, clears the cache and stops at the first error.
- This changelog, in English and Bangla.
- The Docker container creates the `sessions` table on start if it is missing (`docker/sql/sessions.sql`, run by `docker/entrypoint.sh`). An existing table is not changed.

#### Safety
- `bin/build.sh` does not run `doctrine:schema:update --force`, which drops every table that no entity maps to. Preview schema changes with `php bin/console doctrine:schema:update --dump-sql`, take a backup, and apply only reviewed statements.
- `bin/build.sh` does not delete `composer.lock`, so `composer install` keeps using the locked package versions.

#### Verified
- 339 of 339 entity mappings are valid.
- The service container lint passes.
- 26 tests pass.

### বাংলা

#### সংশোধন
- `assets:install` এখন আর `public/bundles`-এ কমিট করা ফাইলগুলো মুছে ফেলে না। Composer auto-scripts, `docker/build.sh` এবং `bin/build.sh`-এ `--no-cleanup` যোগ করা হয়েছে।

#### সংযোজন
- লোকাল বিল্ড স্ক্রিপ্ট `bin/build.sh` এবং এর টেমপ্লেট `bin/build.sh.dist`। এটি JS রাউট ডাম্প করে, অ্যাসেট ইনস্টল করে, ক্যাশ পরিষ্কার করে এবং প্রথম ত্রুটিতেই থেমে যায়।
- ইংরেজি ও বাংলায় এই পরিবর্তন তালিকা।
- Docker কন্টেইনার চালু হওয়ার সময় `sessions` টেবিল না থাকলে তৈরি করে (`docker/sql/sessions.sql`, চালায় `docker/entrypoint.sh`)। আগে থেকে থাকা টেবিল বদলায় না।

#### নিরাপত্তা
- `bin/build.sh` এখন `doctrine:schema:update --force` চালায় না। এই কমান্ড এমন সব টেবিল মুছে ফেলে যেগুলোর কোনো এনটিটি ম্যাপিং নেই। স্কিমা পরিবর্তনের আগে `php bin/console doctrine:schema:update --dump-sql` দিয়ে যাচাই করুন, ব্যাকআপ নিন এবং শুধু যাচাই করা স্টেটমেন্টগুলো প্রয়োগ করুন।
- `bin/build.sh` এখন `composer.lock` মুছে ফেলে না, তাই `composer install` নির্ধারিত প্যাকেজ সংস্করণই ব্যবহার করে।

#### যাচাই
- ৩৩৯টি এনটিটি ম্যাপিংয়ের সবগুলোই সঠিক।
- সার্ভিস কনটেইনার lint সফল হয়েছে।
- ২৬টি টেস্ট সফল হয়েছে।
