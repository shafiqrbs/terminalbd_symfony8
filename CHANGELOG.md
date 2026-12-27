# Changelog / পরিবর্তন তালিকা

Each entry is written in English first, then in Bangla.
প্রতিটি পরিবর্তন প্রথমে ইংরেজিতে, তারপর বাংলায় লেখা হয়েছে।

## 2026-12-27

### English

#### Added

- Medicine stock Excel download (`/medicine/stock/`, Tools menu, store owners only; `GET /medicine/stock/export`):
  - Two choices. "Remaining Stock: Yes" puts the remaining quantity in the `OpeningStock` column, and "Remaining Stock: No" writes 0 there.
  - The file has the 12 columns of the `medicine_export_*.xlsx` files and follows the filters on the page. Barcodes are saved as text, so leading zeros are kept.
- Customer Excel download (`/crm/`, "Download Excel" button, store owners and CRM managers; `GET /crm/export`):
  - Two choices. "With Outstanding" has each customer's sales, receive and outstanding amounts, highest outstanding first. "Without Outstanding" has the same customers with 0 in the three amount columns.
  - It lists customers with at least one approved sales entry. The page's search filters do not change it.
  - Mobiles without a leading 0 get one, and `88017…` / `+88017…` become `017…`. A customer with no mobile gets a placeholder number made from the customer id, so do not send SMS to those numbers. The database is not changed.
- Vendor Excel download (`/medicine/vendor/`, "Download Excel" button, store owners and users with the medicine purchase role; `GET /medicine/vendor/export`):
  - It has company name, name, mobile, email, address and outstanding (purchase minus payment), with the largest total purchase first. A negative amount means the vendor was paid more than was purchased.
  - It lists vendors with at least one approved purchase entry. The page's search box does not change it.
  - A vendor with no mobile gets a placeholder number made from the vendor id (most vendors have none), so do not call or SMS those numbers.
- The stock and customer downloads raise PHP's memory limit to 512 MB when the server's limit is lower.

#### Fixed

- Inventory item export (`/inventory/item/`):
  - The Excel export (`item_stock_export_excel`) crashed on a missing class and on a sales query that does not exist, and no page linked to it. It now downloads the stock item list and has an "Export Excel" button.
  - The column labels are the CSV's existing ones, unchanged.
  - The CSV and Excel files have the same 15 columns and the same rows (`App\Inventory\Service\ItemExport`), and both follow the filters on the page. Before, the CSV button always exported every item.
  - Item names with a comma no longer shift the CSV columns.
  - Remaining quantity is now the one shown on the page. Before, the CSV left out stock adjustments.

#### Verified

- The stock file for store 136 matches the sample file on all 16,283 items; only two units ("1" and "5") are now text instead of numbers.
- The customer files for stores 227, 154 and 101 (73,920 customers) match the query row by row.
- The vendor files for stores 227, 270 and 154 match the query row by row, and their totals match the purchase table.
- The inventory CSV and Excel files match in every cell for the store with 3,073 items, and the remaining total matches the database.

### বাংলা

#### সংযোজন

- মেডিসিন স্টকের Excel ডাউনলোড (`/medicine/stock/`, Tools মেনু, শুধু স্টোর মালিকের জন্য; `GET /medicine/stock/export`):
  - দুটি অপশন আছে। "Remaining Stock: Yes" দিলে `OpeningStock` কলামে অবশিষ্ট স্টকের পরিমাণ থাকে, আর "Remaining Stock: No" দিলে সেখানে 0 থাকে।
  - ফাইলে `medicine_export_*.xlsx` ফাইলের ১২টি কলামই আছে এবং পেজে দেওয়া ফিল্টার অনুযায়ী ডাউনলোড হয়। বারকোড টেক্সট হিসেবে থাকে, তাই শুরুর শূন্য হারায় না।
- কাস্টমারের Excel ডাউনলোড (`/crm/`, "Download Excel" বাটন, স্টোর মালিক ও CRM ম্যানেজারের জন্য; `GET /crm/export`):
  - দুটি অপশন আছে। "With Outstanding" দিলে প্রত্যেক কাস্টমারের বিক্রি, জমা ও বকেয়া থাকে, বেশি বকেয়া আগে। "Without Outstanding" দিলে একই কাস্টমার থাকে, তবে টাকার তিনটি কলামে 0 থাকে।
  - যেসব কাস্টমারের অন্তত একটি অনুমোদিত বিক্রির এন্ট্রি আছে, শুধু তারাই তালিকায় আসে। পেজের সার্চ ফিল্টারে এই তালিকা বদলায় না।
  - মোবাইল নম্বরের শুরুতে 0 না থাকলে যোগ করা হয়, আর `88017…` / `+88017…` হয়ে যায় `017…`। যে কাস্টমারের মোবাইল নেই, তার জন্য কাস্টমার id থেকে একটি কাল্পনিক নম্বর বসানো হয়, তাই ওই নম্বরে SMS পাঠাবেন না। ডাটাবেসে কোনো পরিবর্তন হয় না।
- ভেন্ডরের Excel ডাউনলোড (`/medicine/vendor/`, "Download Excel" বাটন, স্টোর মালিক ও মেডিসিন পারচেজ রোলের ইউজারের জন্য; `GET /medicine/vendor/export`):
  - এতে কোম্পানির নাম, নাম, মোবাইল, ইমেইল, ঠিকানা ও বকেয়া (ক্রয় থেকে পেমেন্ট বাদ) থাকে, মোট ক্রয় যার বেশি সে আগে। টাকার পরিমাণ ঋণাত্মক হলে বুঝতে হবে, ক্রয়ের চেয়ে বেশি পেমেন্ট করা হয়েছে।
  - যেসব ভেন্ডরের অন্তত একটি অনুমোদিত ক্রয়ের এন্ট্রি আছে, শুধু তারাই তালিকায় আসে। পেজের সার্চ বক্সে এই তালিকা বদলায় না।
  - যে ভেন্ডরের মোবাইল নেই (বেশির ভাগেরই নেই), তার জন্য ভেন্ডর id থেকে একটি কাল্পনিক নম্বর বসানো হয়, তাই ওই নম্বরে কল বা SMS করবেন না।
- সার্ভারের PHP মেমোরি লিমিট কম থাকলে স্টক ও কাস্টমার ডাউনলোড তা বাড়িয়ে 512 MB করে নেয়।

#### সংশোধন

- ইনভেন্টরি আইটেম এক্সপোর্ট (`/inventory/item/`):
  - Excel এক্সপোর্ট (`item_stock_export_excel`) একটি অনুপস্থিত ক্লাস ও অস্তিত্বহীন একটি বিক্রির কুয়েরির কারণে ক্র্যাশ করত, আর কোনো পেজে এর লিংকও ছিল না। এখন এটি স্টক আইটেমের তালিকা ডাউনলোড করে এবং পেজে "Export Excel" বাটন আছে।
  - কলামের শিরোনাম CSV-তে আগে যা ছিল তা-ই আছে, বদলানো হয়নি।
  - CSV ও Excel ফাইলে একই ১৫টি কলাম ও একই সারি থাকে (`App\Inventory\Service\ItemExport`), আর দুটিই পেজের ফিল্টার অনুযায়ী ডাউনলোড হয়। আগে CSV বাটনে সব সময় সব আইটেম আসত।
  - আইটেমের নামে কমা থাকলেও CSV-এর কলাম আর সরে যায় না।
  - অবশিষ্ট পরিমাণ এখন পেজে যা দেখায় তা-ই। আগে CSV-তে স্টক অ্যাডজাস্টমেন্ট বাদ পড়ত।

#### যাচাই

- স্টোর ১৩৬-এর স্টক ফাইল নমুনা ফাইলের ১৬,২৮৩টি আইটেমের সঙ্গেই মিলেছে; শুধু দুটি ইউনিট ("1" ও "5") এখন সংখ্যার বদলে টেক্সট।
- স্টোর ২২৭, ১৫৪ ও ১০১-এর (৭৩,৯২০ কাস্টমার) কাস্টমার ফাইল কুয়েরির প্রতিটি সারির সঙ্গে মিলেছে।
- স্টোর ২২৭, ২৭০ ও ১৫৪-এর ভেন্ডর ফাইল কুয়েরির প্রতিটি সারির সঙ্গে মিলেছে, আর মোট টাকা ক্রয়ের টেবিলের সঙ্গে মিলেছে।
- ৩,০৭৩ আইটেমের স্টোরে ইনভেন্টরির CSV ও Excel ফাইলের প্রতিটি ঘর মিলেছে, আর মোট অবশিষ্ট পরিমাণ ডাটাবেসের সঙ্গে মিলেছে।

## 2026-12-06

### English

#### Added

- PDF and Print on every report: all 68 MIS reports (top bar) and every admin page whose URL contains `/report`, about 150 across Medicine, Business, Accounting, Inventory, Hospital, Doctor Prescription and Restaurant (page header, next to the date).
  - Both use the report as it is on screen, so chosen filters and AJAX-loaded tables are included. Filter forms, buttons and pagination are left out, and the company and report name go on top.
  - **PDF** (`POST /report-pdf`, `App\Report\Controller\ReportPdfController`, `App\Report\Pdf\ReportPdf`, style in `public/assets/print/css/report-pdf.css`): A4, landscape for reports with 7 or more columns, with "Printed <local time>" and "Page X of Y" in the footer. It needs a login and a CSRF token. The browser's HTML is cut down to tables and text, and wkhtmltopdf runs with JavaScript, local file access and links off. Server binary: `WKHTMLTOPDF_BINARY`, otherwise `xvfb-run` + `/usr/bin/wkhtmltopdf` as the existing PDF actions use.
  - **Print** prints only the report. Before, the 13 MIS reports without `#print-area` printed a blank page, and admin pages printed the whole screen.
  - Shared script: `public/assets/js/report-export.js`.
- Report filters: empty Start Date / End Date fields show today.
- The PDF and Print buttons have two colours: PDF is red, and Print is white on the MIS top bar and blue (the accent colour) on admin report pages.

#### Changed

- Login page (`templates/User/Security/login.html.twig`, `public/assets/css/login-modern.css`):
  - The module tiles are now Medicine POS, Restaurant POS, Hospital & Diagnostic, Trading Business, Prescription and Accounting, in three rows. The line under the heading lists the same modules.
  - The logo is centred in the blue panel.
  - The two sides line up: the logo starts level with "Sign in", and the last row of tiles ends level with the copyright line.
  - The POSKeeper contact block sits under the login button: address, phone numbers, email and website. The numbers open a WhatsApp chat, the email opens the mail app and the website opens in a new tab.
  - The copyright reads "© 2018–<current year> Terminalbd.com".
- Faster Hospital pages (store 101, the largest: 113 pages in total went from 20.1 s to 11.0 s; figures in `docs/plans/query-performance.md`, "Hospital module"):
  - New date indexes on hospital payments and doctor invoices (migration `Version20261208090000`, step 10 of `docs/sql/live-database-updates.sql`; additive, built online). The HMS dashboard went from 0.82 s to 0.14 s, and the sales summary from 1.7 s to 0.66 s.
  - The doctor filter dropdowns on the invoice, admission, report-process and prescription lists read the doctor ids from an index, then load only those doctors (`InvoiceRepository::getAssignProcess()`). Doctors with the same name are now listed in id order.
- Accounting sales lists (HMS, Medicine, Business, Restaurant, Hotel and general) no longer sort the store's every row by a second column that never changed the order (`AccountSalesRepository::findWithSearch()`). The HMS and Medicine lists page without DISTINCT. The HMS sales list went from 1.04 s to 0.46 s.
- Medicine purchase forms and the three Accounting purchase forms load each vendor's account head in the same query (`MedicineVendorRepository::withInverseOneToOnes()`). Before, each vendor in the select box cost one more query (about 480 on the largest store).

- MIS reports (`/mis/…`, all 68 pages on `base-report.html.twig`) use the admin theme's design, in the new `public/assets/print/css/report-modern.css`:
  - The top bar is a blue gradient. Print is a white pill on the right, and the dropdown menus are white cards.
  - The filter bar is the amber filter group, with 30px fields and a blue Search button.
  - The report title is a white card, including the reports that build their title without `.print-header`.
  - Tables are white cards with striped rows and right-aligned numbers. Header colours come from the theme palette, and total rows are dark slate.
  - Screen only: printed reports look the same as before.

- Hospital MIS reports (`templates/Report/Hospital/`, `public/assets/print/css/report-modern.css`):
  - Users Base Sales Overview (Hospital dashboard and User Sales) is one table: a row per user, a column per amount and a Grand Total row. It is shared as `_user-sales-overview.html.twig`.
  - Data rows tagged with a header colour (Referred Sales) are plain striped rows with a bold label; header rows without a colour use the accent blue.
  - Filter bars made of boxes are one even grid of 30px fields inside the amber bar; select2 boxes match the other fields, and the Excel button is purple.
  - Date-and-time filters default to today, 00:00 to 23:59.
- Medicine Purchase (new and manual, `templates/Medicine/Purchase/`, `theme-modern.css`):
  - The vendor and company fields sit on one line inside the panel, with New Vendor joined to the vendor field.
  - The item-entry fields are one aligned grid with labels on top. Unit and TP Price are grey read-outs joined to their field, and Add is the accent blue.

#### Fixed

- Medicine Report → Product brand stock sales price (`productPurchaseStockSalesPriceReport()`):
  - It joined every sales line of each medicine, which multiplied every total by the number of sales and filled the database server's disk with a temporary table. It now sums the purchase lines only, and also returns the quantity columns the page shows.
  - The page is paged over the grouped rows, not over purchases.

- Hospital MIS → Users Base Sales Overview: the Grand Total added only the last user's Due Receive; it now adds every user's.
- Hospital MIS → Monthly Commission Details crashed (500) because the page was not given the company; it loads now.
- Medicine Purchase: the unit of the chosen medicine never showed because the Unit label had the id `unit green`; it is `unit` now. Unit and TP Price no longer submit the add-item form when clicked.

### বাংলা

#### সংযোজন

- প্রতিটি রিপোর্টে PDF ও Print: MIS-এর সব ৬৮টি রিপোর্টে (উপরের বারে), এবং যেসব অ্যাডমিন পেজের URL-এ `/report` আছে সেগুলোতে (পেজের হেডারে, তারিখের পাশে)। এমন পেজ প্রায় ১৫০টি: মেডিসিন, বিজনেস, অ্যাকাউন্টিং, ইনভেন্টরি, হাসপাতাল, ডক্টর প্রেসক্রিপশন ও রেস্টুরেন্টে।
  - দুটিই রিপোর্টটি স্ক্রিনে যেমন দেখা যায় তেমনভাবে নেয়, তাই বেছে নেওয়া ফিল্টার ও AJAX দিয়ে লোড হওয়া টেবিলও থাকে। ফিল্টার ফর্ম, বাটন ও পেজিং বাদ যায়, আর উপরে কোম্পানি ও রিপোর্টের নাম বসে।
  - **PDF** (`POST /report-pdf`, `App\Report\Controller\ReportPdfController`, `App\Report\Pdf\ReportPdf`, ডিজাইন `public/assets/print/css/report-pdf.css`-এ): A4 সাইজ; ৭ বা তার বেশি কলামের রিপোর্ট আড়াআড়ি (ল্যান্ডস্কেপ) হয়। ফুটারে থাকে "Printed <স্থানীয় সময়>" ও "Page X of Y"। এর জন্য লগইন ও CSRF টোকেন লাগে। ব্রাউজার থেকে আসা HTML কেটে শুধু টেবিল ও লেখা রাখা হয়, আর wkhtmltopdf চলে JavaScript, লোকাল ফাইল পড়া ও লিংক বন্ধ রেখে। সার্ভারে প্রোগ্রামের পথ `WKHTMLTOPDF_BINARY` দিয়ে দেওয়া যায়; না দিলে আগের PDF অ্যাকশনগুলোর মতো `xvfb-run` + `/usr/bin/wkhtmltopdf` ব্যবহার হয়।
  - **Print** এখন শুধু রিপোর্টটুকু প্রিন্ট করে। আগে `#print-area` ছাড়া MIS-এর ১৩টি রিপোর্টে ফাঁকা পাতা প্রিন্ট হতো, আর অ্যাডমিন পেজে পুরো স্ক্রিন প্রিন্ট হতো।
  - সবার জন্য একটিই স্ক্রিপ্ট: `public/assets/js/report-export.js`।
- রিপোর্টের ফিল্টার: Start Date / End Date ফাঁকা থাকলে আজকের তারিখ দেখায়।
- PDF ও Print বাটন এখন দুই রঙের: PDF লাল, আর Print MIS-এর উপরের বারে সাদা এবং অ্যাডমিন রিপোর্ট পেজে নীল (অ্যাকসেন্ট রং)।

#### পরিবর্তন

- লগইন পেজ (`templates/User/Security/login.html.twig`, `public/assets/css/login-modern.css`):
  - মডিউলের টাইলগুলো এখন তিন সারিতে: Medicine POS, Restaurant POS, Hospital & Diagnostic, Trading Business, Prescription ও Accounting। শিরোনামের নিচের লাইনেও একই মডিউলগুলোর নাম আছে।
  - লোগো নীল প্যানেলের মাঝখানে বসানো হয়েছে।
  - দুই পাশ এখন সমান রেখায়: লোগো "Sign in"-এর সমান উচ্চতায় শুরু হয়, আর টাইলের শেষ সারি কপিরাইট লাইনের সমান রেখায় শেষ হয়।
  - লগইন বাটনের নিচে POSKeeper-এর যোগাযোগের তথ্য: ঠিকানা, ফোন নম্বর, ইমেইল ও ওয়েবসাইট। নম্বরে ক্লিক করলে WhatsApp চ্যাট খোলে, ইমেইলে ক্লিক করলে মেইল অ্যাপ খোলে, আর ওয়েবসাইট নতুন ট্যাবে খোলে।
  - কপিরাইট এখন "© 2018–<চলতি বছর> Terminalbd.com"।
- হাসপাতালের পেজগুলো দ্রুত হয়েছে (সবচেয়ে বড় স্টোর ১০১-এ মোট ১১৩টি পেজ ২০.১ সেকেন্ড থেকে ১১.০ সেকেন্ডে নেমেছে; বিস্তারিত হিসাব `docs/plans/query-performance.md`-এর "Hospital module" অংশে):
  - হাসপাতালের পেমেন্ট ও ডাক্তার ইনভয়েসে তারিখের নতুন ইনডেক্স যোগ হয়েছে (মাইগ্রেশন `Version20261208090000`, `docs/sql/live-database-updates.sql`-এর ধাপ ১০; শুধু নতুন ইনডেক্স যোগ হয়, টেবিল লক না করেই তৈরি হয়)। HMS ড্যাশবোর্ড ০.৮২ থেকে ০.১৪ সেকেন্ডে, আর সেলস সামারি ১.৭ থেকে ০.৬৬ সেকেন্ডে নেমেছে।
  - ইনভয়েস, ভর্তি, রিপোর্ট-প্রসেস ও প্রেসক্রিপশন তালিকার ডাক্তার ফিল্টার ড্রপডাউন এখন ইনডেক্স থেকে ডাক্তারের আইডি পড়ে, তারপর শুধু সেই ডাক্তারদের লোড করে (`InvoiceRepository::getAssignProcess()`)। একই নামের ডাক্তাররা এখন আইডি অনুযায়ী সাজানো থাকে।
- অ্যাকাউন্টিং সেলস তালিকাগুলো (HMS, মেডিসিন, বিজনেস, রেস্টুরেন্ট, হোটেল ও সাধারণ) আর দ্বিতীয় একটি কলাম দিয়ে স্টোরের সব সারি সাজায় না; সেই কলাম ক্রমে কখনো কোনো পরিবর্তন আনত না (`AccountSalesRepository::findWithSearch()`)। HMS ও মেডিসিন তালিকার পেজিং এখন DISTINCT ছাড়া হয়। HMS সেলস তালিকা ১.০৪ থেকে ০.৪৬ সেকেন্ডে নেমেছে।
- মেডিসিন ক্রয়ের ফর্মগুলো ও অ্যাকাউন্টিংয়ের তিনটি ক্রয় ফর্ম এখন প্রতিটি ভেন্ডরের অ্যাকাউন্ট হেড একই কোয়েরিতে লোড করে (`MedicineVendorRepository::withInverseOneToOnes()`)। আগে সিলেক্ট বক্সের প্রতিটি ভেন্ডরের জন্য আরও একটি কোয়েরি লাগত (সবচেয়ে বড় স্টোরে প্রায় ৪৮০টি)।

- MIS রিপোর্টগুলো (`/mis/…`, `base-report.html.twig` ব্যবহারকারী সব ৬৮টি পেজ) এখন অ্যাডমিন থিমের ডিজাইনে, নতুন ফাইল `public/assets/print/css/report-modern.css`-এ:
  - উপরের বার নীল গ্রেডিয়েন্টে। Print বাটন ডান পাশে সাদা পিল, আর ড্রপডাউন মেনুগুলো সাদা কার্ড।
  - ফিল্টার বার অ্যাম্বার রঙের ফিল্টার গ্রুপ, ৩০px ফিল্ড ও নীল Search বাটনসহ।
  - রিপোর্টের শিরোনাম সাদা কার্ডে, `.print-header` ছাড়া শিরোনাম বানানো রিপোর্টগুলোতেও।
  - টেবিলগুলো সাদা কার্ড, সারিগুলো একটার পর একটা হালকা রঙে, আর সংখ্যা ডানে সারিবদ্ধ। হেডারের রং থিমের প্যালেট থেকে নেওয়া, আর মোটের সারি গাঢ় স্লেট রঙে।
  - শুধু স্ক্রিনে: প্রিন্ট করা রিপোর্ট আগের মতোই থাকে।

- হাসপাতাল MIS রিপোর্ট (`templates/Report/Hospital/`, `public/assets/print/css/report-modern.css`):
  - Users Base Sales Overview (হাসপাতাল ড্যাশবোর্ড ও User Sales) এখন একটি টেবিল: প্রতি ইউজারে একটি সারি, প্রতি অঙ্কে একটি কলাম এবং একটি Grand Total সারি। এটি `_user-sales-overview.html.twig` হিসেবে দুই পেজে শেয়ার করা।
  - হেডারের রঙ দেওয়া ডেটা সারি (Referred Sales) এখন সাধারণ স্ট্রাইপ সারি, লেবেল বোল্ড; রঙ ছাড়া হেডার সারি অ্যাকসেন্ট নীল।
  - বক্স দিয়ে তৈরি ফিল্টার বার এখন অ্যাম্বার বারের ভেতরে ৩০px ফিল্ডের একটি সমান গ্রিড; select2 বক্স অন্য ফিল্ডের মতো, আর Excel বাটন বেগুনি।
  - তারিখ-ও-সময় ফিল্টারে ডিফল্ট আজকের দিন, ০০:০০ থেকে ২৩:৫৯।
- মেডিসিন পারচেজ (new ও manual, `templates/Medicine/Purchase/`, `theme-modern.css`):
  - ভেন্ডর ও কোম্পানি ফিল্ড প্যানেলের ভেতরে এক লাইনে, New Vendor বাটন ভেন্ডর ফিল্ডের সাথে যুক্ত।
  - আইটেম এন্ট্রির ফিল্ডগুলো উপরে লেবেলসহ একটি সাজানো গ্রিড। Unit ও TP Price ফিল্ডের সাথে যুক্ত ধূসর মান-প্রদর্শক, আর Add বাটন অ্যাকসেন্ট নীল।

#### সংশোধন

- মেডিসিন রিপোর্ট → Product brand stock sales price (`productPurchaseStockSalesPriceReport()`):
  - আগে এটি প্রতিটি ওষুধের সব বিক্রয় লাইন যুক্ত করত, ফলে প্রতিটি মোট অঙ্ক বিক্রয়ের সংখ্যা দিয়ে গুণ হয়ে যেত, আর অস্থায়ী টেবিলে ডাটাবেস সার্ভারের ডিস্ক ভরে যেত। এখন এটি শুধু ক্রয় লাইনের যোগফল নেয়, এবং পেজে দেখানো পরিমাণের কলামগুলোও ফেরত দেয়।
  - পেজিং এখন ক্রয় অনুযায়ী না হয়ে গ্রুপ করা সারি অনুযায়ী হয়।

- হাসপাতাল MIS → Users Base Sales Overview: Grand Total-এ শুধু শেষ ইউজারের Due Receive যোগ হতো; এখন সব ইউজারের যোগ হয়।
- হাসপাতাল MIS → Monthly Commission Details পেজে কোম্পানি পাঠানো হতো না বলে এটি ক্র্যাশ করত (500); এখন খোলে।
- মেডিসিন পারচেজ: Unit লেবেলের id `unit green` থাকায় বাছাই করা ওষুধের ইউনিট কখনো দেখাত না; এখন id `unit`। Unit ও TP Price-এ ক্লিক করলে আর আইটেম যোগের ফর্ম সাবমিট হয় না।

## 2026-12-05

### English

#### Added

- Medicine stock ledger: every stock movement now writes a row to `medicine_stock_history` with its opening, quantity and closing stock, linked to the line that caused it. Requirements are in `docs/plans/medicine-stock-history-spec.md`; the plan and decisions are in `docs/plans/medicine-stock-history.md`.
  - The ledger is kept per medicine, and a row is written when the stock actually changes, so every row's closing equals `remainingQuantity`.
  - Covered: purchases (when approved, bonus included), sales, sales returns, purchase returns, damages and adjustments.
  - Writing a line again adds nothing; an edited line writes only the difference; a deleted line gets a reversing row. Rows are never deleted.
  - If stock changed outside the ledger (the old app, bulk SQL, imports), a `reconcile` row closes the gap.
  - Each write runs in one database transaction with the stock update and locks the stock row.
- `MedicineStockHistoryListener` (Doctrine `onFlush`) notes which stock lines change in each save. `MedicineStockRepository::remainingQnt()`, which every stock update goes through, writes their ledger rows. The POS sale and Android sales sync paths, which update stock with SQL, now do the same.
- Console command `app:medicine:stock-history:backfill` fills the ledger from past transactions:
  - only for medicines with no ledger rows yet;
  - a dry run unless `--execute` is given;
  - options `--config`, `--stock`, `--all` and `--limit`.
- New page Medicine → Manage Stock → **Stock Ledger** (`/medicine/stock/ledger`):
  - pick a medicine and filter by date and type;
  - opening stock, stock in, stock out and closing stock for the period;
  - every movement with a link to its invoice;
  - only the user's own store's medicines can be opened.
- Login page: an eye button in the password field shows or hides the password.
- SQL script `docs/plans/medicine-stock-history-opening.sql` adds one `opening` row per medicine to the stock ledger from its current stock (`remainingQuantity`). It's an alternative to the backfill command: those medicines' ledger starts today, without past transactions. Medicines that already have ledger rows or have zero stock are skipped. It includes a read-only preview, a check query and an undo query.

- Cash flow ledger: every cash, bank and mobile movement (AccountCash row) now writes a row to `account_cash_flow` with its opening amount, debit (money in), credit (money out), closing amount and the counterpart account (customer, vendor, expense, bank, head). Requirements are in `docs/plans/account-cash-flow-spec.md`; the plan and decisions are in `docs/plans/account-cash-flow.md`.
  - One ledger per account: Cash (under the store's default Cash account), each bank, each mobile account, and an "Unassigned" ledger for entries with no account.
  - New entries write an `entry` row, edits an `adjust` row with the difference, deletes a `reversal` row; rows are never deleted. `account_cash_flow_balance` holds each ledger's current closing and is locked while writing, so two users can't break the chain.
  - Written by `AccountCashFlowListener` (Doctrine), by every bulk delete of cash rows (26 places now go through `AccountCashFlowRepository::deleteQuery()`), and by the POS/Android sales SQL path.
- Console command `app:accounting:cash-flow`: backfill (`--store` / `--all`, dry run unless `--execute`), `--reconcile` for rows changed outside Doctrine, and `--check`.
- SQL script `docs/plans/account-cash-flow.sql` for the live database: creates the tables, then previews, backfills and checks one store, without the console.
- New page Accounting → Cash → **Cash Flow Ledger** (`/accounting/transaction/cash-flow-ledger`): account and sub-account summary for a period, and each account's ledger in a pop-up with AJAX paging and type filter.
- Symfony web debug toolbar for development (`symfony/web-profiler-bundle`, `symfony/debug-bundle`, dev only).

- PDF download on Cash Overview and the Cash Flow Ledger (summary, one account, and the ledger pop-up), in one shared layout: company name, mobile and address at the top, report title, period and printed date on the right, page numbers at the bottom. Built with wkhtmltopdf (`TransactionController::cashPdf()`); the Cash Overview Download used to open a print page.
- Date indexes for the Medicine dashboard (migration Version20261205180000): `medicine_sales` (medicineConfig_id, process, created), `account_purchase` (globalOption_id, process, created), `Expenditure` (globalOption_id, process, updated), `medicine_stock` (medicineConfig_id, minQuantity). Additive, built online.
- Symfony dev bar file links (controller, templates) open in VS Code (`framework.ide`, dev only).
- `docs/sql/live-database-updates.sql`: one common SQL file for server deployment with every live database change in order (0 check, 1 medicine_stock_history, 2 account_cash_flow, 3 dashboard indexes, 4 deploy, 5 cash flow backfill, 6 stock ledger opening rows), each step described. Re-runnable; schema steps record their migrations. New database changes go at its end.

#### Changed

- Migration `migrations/Version20261205000000.php`: in `medicine_stock_history`, the links to source lines, warehouse and user change from `ON DELETE CASCADE` to `ON DELETE SET NULL`, so deleting a line keeps its ledger rows. Only this table changes.

- Cash Overview, Cash Summary and MIS Reports read their cash, bank, mobile and account-head figures from the cash flow ledger (fast: about 0.03 s instead of about 6 s). Bank and mobile tables now include "Unassigned" rows, so each adds up to its method total; negative closings are shown. Stores whose ledger isn't built yet keep the old queries.
- Balance Transfer entry: From and To are cards with Cash / Bank / Mobile tabs, showing only the chosen method's account field; Amount and Remark sit in a third card.
- Accounting Configuration form rearranged into General and Print sections.
- Medicine dashboard: the Balance and Expense cards read the cash flow ledger (`AccountCashFlowRepository::methodBalance()` / `typePaid()`), falling back to the old queries when a store has no ledger or the page is filtered by user.
- Medicine dashboard loads in about 0.5 s instead of 13–23 s: the new indexes, and the daily / hourly / monthly sales queries filter `created` by date range instead of `YEAR()` / `MONTH()` / `DAY()`, so the index is used. Same results (checked on November, 21-11 and 2025).

- Faster pages on the largest store (median of 3 loads, same output): Cash monthly report 92 s → 0.44 s; Hand cash 8.7 s → 0.42 s; All account cash 9.2 s → 0.62 s; Account sales list 8.8 s → 0.50 s; Medicine sales list 270 → 24 ms; Medicine sales-item list 334 → 31 ms; HMS invoice list 1.4 → 0.68 s. Hidden reads on each POS sale: about 4.1 s → 0.24 s. Plan, all figures and next steps: `docs/plans/query-performance.md`.
  - 24 composite indexes (store + process/method/customer + date) on `AccountCash`, `account_sales`, `medicine_sales`, `medicine_sales_item`, `medicine_purchase`, `account_purchase`, `hms_invoice` and `Customer` (migration `Version20261206090000`, `#[ORM\Index]` on the entities, step 7 of `docs/sql/live-database-updates.sql`). Additive, built online; +2.5 GB.
  - 23 raw SQL report queries in Accounting, Medicine and Hospital filter by a date range instead of `MONTHNAME()` / `YEAR()` (new `App\Tool\Service\SqlDateRange`), so the indexes are used.
  - Monthly and yearly cash reports read their opening balances in 2 queries (`AccountCashRepository::openingBalanceGroupSeries()`) instead of one full-history sum per day / month.
  - `AccountCashRepository::openingBalance()` is native SQL with an index hint (MySQL chose a slower index).
  - Medicine sales-item list loads each row's sale and medicine with the rows (71 → 46 queries).
  - Prod Doctrine query and result cache use cache pools (`config/packages/doctrine.yaml`); before, DQL was parsed again on every request.
- Hospital invoice search: the created and released date filters use a date range instead of `LIKE 'Y-m-d%'`; the employee filter list is sorted by name.

- Query speed, round 2 (largest store, median of 3 loads; details in `docs/plans/query-performance.md`): HMS report process 2.1 s → 0.63 s; Account sales list 0.50 s → 0.06 s; Medicine sales and sales-item lists `?page=2` 0.33 s and 8.7 s → about 0.02 s; All account cash 0.62 s → 0.33 s; Hand cash 0.42 s → 0.29 s; HMS invoice list 0.68 s → 0.49 s.
  - Account sales "process head" and "created by" dropdowns read the store's distinct values by index probes (new `App\Tool\Service\SkipScan`) instead of grouping every sale.
  - Cash list count filters `transactionMethod` directly instead of through a join.
  - HMS report list pages without `DISTINCT`; its test dropdown is sorted by test code.
  - Business invoice new/edit loads customers (id and name only) just for the distribution form, which is the only one that lists them (store 98: 0.53 s → 0.04 s).
  - 27 more raw SQL reports in Business, Inventory, DoctorPrescription, Hospital and Restaurant filter by a date range instead of `YEAR()` / `MONTHNAME()` / `MONTH()` (new `SqlDateRange::monthNumber()`).
  - 3 hospital indexes (migration `Version20261207090000`, step 8 of `docs/sql/live-database-updates.sql`).

- Business module speed (store 98, 6.5k customers): Accounting → Business → Sales receive 2.9 s / 19,474 queries → 0.67 s / 19 queries; Business store list and store ledger 0.65 s → 0.07 s; Sales DSR report 0.80 s → 0.28 s.
  - Customer select boxes in 7 forms load each customer's account head and vendors in the same query (`CustomerRepository::withInverseOneToOnes()`); before, each customer cost 3 more queries.
  - Store, store-ledger and report customer lists, and the invoice customer list, load only id and name (`CustomerRepository::findIdNameList()`).

#### Fixed

- Approving a balance transfer no longer fails with "Undefined property `$branches`": the unused branch code was removed from `AccountBalanceTransfer` and its cash and transaction writers.
- Cash Flow Ledger: the type filter now applies to the summary tables' receive and payment too (it used to apply only to an account's ledger).

- Hospital invoice search: giving both a created and a released date no longer lets the second overwrite the first (they shared one `:created` parameter).

- Medicine sales and sales-item lists: going to page 2 of the default (today's) list no longer drops the date and lists the store's whole history.
- Medicine sales search: invoice, name, mobile, process and amount are passed as bound parameters instead of being pasted into the query (SQL injection).

- Business stock: "Delete" (all stock items) no longer runs on a plain GET link, where any request to `/business/stock/all-stock-delete` (a prefetch, a crawler, an image tag) deleted every product of the store. It is now a POST form with a CSRF token and a confirm prompt, only for `ROLE_DOMAIN` (the action had no role check before). A GET is refused and nothing is deleted.
- Business stock: "Reset" (`/business/stock-reset`), which recalculates every item's purchase, return and adjustment totals, gets the same protection: POST form with a CSRF token and a confirm prompt, `ROLE_DOMAIN` only, and a message when it is done.
- Business (and Accounting → Business): 80 more routes that changed data on a plain GET - deletes, approvals, status toggles, "new" (which creates a draft), inline updates, barcode adds, group approve/revise, commission process - now run only with a CSRF token, so loading the URL alone (a prefetch, a crawler, a link or image on another site) does nothing. `App\Security\WriteRouteGuard` holds the list. The buttons work as before: `base.html.twig` loads `assets/js/write-guard.js`, which adds the token to every same-origin AJAX call as the `X-CSRF-Token` header and sends a click on a plain link to one of these routes as a POST with the token. Opening such a URL directly goes back to the previous page with a message; an AJAX call without the token gets a 403.
- Business invoice: opening the edit URL of a Done, Delivered or Canceled invoice no longer reopens it. The check that sends a finished invoice to its view page ran after the invoice had already been set back to "Created", so it never matched: the invoice's quantities went back into stock while its accounting entries stayed. Open invoices (Hold, Created, Revised, Quotation, In-progress, Condition) open for editing as before.
- Console command `app:business:invoice-accounting-dedupe` removes the extra "Sales" accounting rows of Business invoices that were approved more than once without a reverse (137 invoices on the local copy), which counted the sale 2-4 times in the customer's balance and in cash. Per invoice it keeps the row matching the invoice's current total; removed rows' cash goes through the cash flow ledger and the customer's later stored balances are corrected. Customers whose balance would end below zero are left for a manual check. Dry run (done in a transaction and rolled back) unless `--execute`; `--report` writes the plan as CSV. Step 9 of `docs/sql/live-database-updates.sql`.

#### Verified

- Tests on real data inside rolled-back transactions:
  - sales add, edit and delete;
  - approving an 11-line purchase;
  - adjustment approval;
  - the POS SQL path;
  - unbroken opening/closing chains.
- In the browser:
  - a POS sale, adding and deleting a damage, and approving an adjustment each wrote the correct row;
  - the Stock Ledger page with filters, paging and the store check.
- Backfill dry run for one store: 16,041 medicines, 2.4 million rows, and only 22 needing a reconcile row. Mapping check: 340 entities valid; `lint:container` OK.
- Cash flow ledger: stores 154, 303, 86 and 119 backfilled with every ledger equal to AccountCash and nothing to reconcile; 14 write tests (add, edit, move, delete, cascade, reverse) passed inside a rolled-back transaction; a second writer waits for the ledger lock and reads the right opening. Store 154's Cash Overview gives the same totals as before (1,526,220).
- Query speed round: every changed page gives the same HTML as before (except the hospital employee list, now sorted by name); the new opening-balance code equals the old one in 1,104 checks on the 6 largest stores (0 differences); old and new date-range SQL return the same rows; the binlog shows no data written by the test runs; mapping check 342 valid; the schema diff lists none of the new indexes.

- Query speed round 2: every measured page gives the same HTML as round 1, except the Medicine `?page=2` pages (now today's list) and the HMS report (same lines; line order inside one invoice and the test dropdown order). The new dropdowns equal the old queries on the 60 largest stores. Mapping check: 342 entities valid; `lint:container` OK.

- Business module: all 70 read-only Business pages render the same HTML as before apart from the order of same-name customers and the DSR executive list (now by name); the binlog showed no writes while loading them.

### বাংলা

#### সংযোজন

- মেডিসিন স্টক লেজার: এখন প্রতিটি স্টক চলাচলে `medicine_stock_history`-এ একটি সারি লেখা হয়, তাতে শুরুর স্টক, পরিমাণ ও শেষের স্টক থাকে এবং যে লাইনের কারণে চলাচল হয়েছে তার সাথে সংযোগ থাকে। প্রয়োজনীয়তা `docs/plans/medicine-stock-history-spec.md`-এ; পরিকল্পনা ও সিদ্ধান্ত `docs/plans/medicine-stock-history.md`-এ।
  - লেজার প্রতিটি ওষুধ অনুযায়ী রাখা হয়, আর স্টক আসলে যখন বদলায় তখনই সারি লেখা হয়, তাই প্রতিটি সারির শেষের স্টক `remainingQuantity`-এর সমান থাকে।
  - অন্তর্ভুক্ত: ক্রয় (অনুমোদনের পর, বোনাসসহ), বিক্রয়, বিক্রয় রিটার্ন, ক্রয় রিটার্ন, ড্যামেজ ও অ্যাডজাস্টমেন্ট।
  - একই লাইন আবার লিখলে নতুন কিছু যোগ হয় না; লাইন সম্পাদনা করলে শুধু পার্থক্যটুকু লেখা হয়; লাইন মুছলে একটি উল্টো সারি লেখা হয়। কোনো সারি মোছা হয় না।
  - লেজারের বাইরে স্টক বদলালে (পুরনো অ্যাপ, সরাসরি SQL, ইমপোর্ট) একটি `reconcile` সারি পার্থক্য মিলিয়ে দেয়।
  - প্রতিটি লেখা স্টক আপডেটের সাথে একই ডাটাবেস ট্রানজ্যাকশনে হয় এবং স্টকের সারিটি লক করে।
- `MedicineStockHistoryListener` (Doctrine `onFlush`) প্রতিবার সেভ করার সময় কোন কোন স্টক লাইন বদলেছে তা টুকে রাখে। প্রতিটি স্টক আপডেট `MedicineStockRepository::remainingQnt()`-এর মধ্য দিয়ে যায়, আর সেখানেই সেগুলোর লেজার সারি লেখা হয়। POS বিক্রয় ও Android বিক্রয় সিঙ্ক SQL দিয়ে স্টক আপডেট করে; সেগুলোও এখন একইভাবে লেজার লেখে।
- কনসোল কমান্ড `app:medicine:stock-history:backfill` পুরনো লেনদেন থেকে লেজার পূরণ করে:
  - শুধু সেই ওষুধগুলোর জন্য, যাদের এখনো কোনো লেজার সারি নেই;
  - `--execute` না দিলে শুধু ড্রাই রান হয়, কিছু লেখা হয় না;
  - অপশন `--config`, `--stock`, `--all` ও `--limit`।
- নতুন পেজ মেডিসিন → Manage Stock → **Stock Ledger** (`/medicine/stock/ledger`):
  - একটি ওষুধ বেছে নিয়ে তারিখ ও ধরন অনুযায়ী ফিল্টার করা যায়;
  - নির্বাচিত সময়ের শুরুর স্টক, স্টক ইন, স্টক আউট ও শেষের স্টক দেখায়;
  - প্রতিটি চলাচল তার ইনভয়েসের লিংকসহ দেখায়;
  - ব্যবহারকারী শুধু নিজের স্টোরের ওষুধ খুলতে পারেন।
- লগইন পেজ: পাসওয়ার্ড ফিল্ডে একটি চোখের বাটন পাসওয়ার্ড দেখায় বা লুকায়।
- SQL স্ক্রিপ্ট `docs/plans/medicine-stock-history-opening.sql` প্রতিটি ওষুধের বর্তমান স্টক (`remainingQuantity`) থেকে স্টক লেজারে একটি করে `opening` সারি যোগ করে। এটি ব্যাকফিল কমান্ডের বিকল্প: সেই ওষুধগুলোর লেজার আজ থেকে শুরু হয়, পুরনো লেনদেন ছাড়া। যেসব ওষুধের আগে থেকেই লেজার সারি আছে বা স্টক শূন্য, সেগুলো বাদ যায়। এতে শুধু-পড়ার প্রিভিউ, যাচাই কুয়েরি ও আগের অবস্থায় ফেরানোর কুয়েরি আছে।

- ক্যাশ ফ্লো লেজার: এখন প্রতিটি ক্যাশ, ব্যাংক ও মোবাইল লেনদেনে (AccountCash সারি) `account_cash_flow`-এ একটি সারি লেখা হয়, তাতে শুরুর পরিমাণ, ডেবিট (জমা), ক্রেডিট (খরচ), শেষের পরিমাণ এবং বিপরীত হিসাব (কাস্টমার, ভেন্ডর, খরচ, ব্যাংক, হেড) থাকে। প্রয়োজনীয়তা `docs/plans/account-cash-flow-spec.md`-এ; পরিকল্পনা ও সিদ্ধান্ত `docs/plans/account-cash-flow.md`-এ।
  - প্রতিটি হিসাবের আলাদা লেজার: ক্যাশ (দোকানের ডিফল্ট ক্যাশ হিসাবের অধীনে), প্রতিটি ব্যাংক, প্রতিটি মোবাইল হিসাব, আর যেসব লেনদেনে হিসাব নেই সেগুলোর জন্য "Unassigned" লেজার।
  - নতুন লেনদেনে `entry` সারি, সম্পাদনায় পার্থক্যসহ `adjust` সারি, মুছলে `reversal` সারি লেখা হয়; কোনো সারি মোছা হয় না। `account_cash_flow_balance`-এ প্রতিটি লেজারের বর্তমান শেষের পরিমাণ থাকে এবং লেখার সময় সেটি লক হয়, তাই দুজন একসাথে লিখলেও হিসাবের ধারা ভাঙে না।
  - `AccountCashFlowListener` (Doctrine), ক্যাশ সারির প্রতিটি একসাথে মোছা (২৬টি জায়গা এখন `AccountCashFlowRepository::deleteQuery()` দিয়ে যায়) এবং POS/Android বিক্রয়ের SQL পথ লেজার লেখে।
- কনসোল কমান্ড `app:accounting:cash-flow`: ব্যাকফিল (`--store` / `--all`, `--execute` না দিলে শুধু ড্রাই রান), Doctrine-এর বাইরে বদলানো সারির জন্য `--reconcile`, এবং `--check`।
- লাইভ ডাটাবেসের জন্য SQL স্ক্রিপ্ট `docs/plans/account-cash-flow.sql`: কনসোল ছাড়াই টেবিল তৈরি করে, তারপর একটি দোকানের প্রিভিউ, ব্যাকফিল ও যাচাই করে।
- নতুন পেজ Accounting → Cash → **Cash Flow Ledger** (`/accounting/transaction/cash-flow-ledger`): নির্দিষ্ট সময়ের হিসাব ও উপ-হিসাবের সারসংক্ষেপ, আর প্রতিটি হিসাবের লেজার পপ-আপে, AJAX পেজিং ও ধরন ফিল্টারসহ।
- ডেভেলপমেন্টের জন্য Symfony ওয়েব ডিবাগ টুলবার (`symfony/web-profiler-bundle`, `symfony/debug-bundle`, শুধু dev-এ)।

- Cash Overview ও Cash Flow Ledger-এ (সারসংক্ষেপ, একটি হিসাব এবং লেজার পপ-আপ) PDF ডাউনলোড, একই নকশায়: উপরে কোম্পানির নাম, মোবাইল ও ঠিকানা; ডানে রিপোর্টের নাম, সময়কাল ও প্রিন্টের তারিখ; নিচে পৃষ্ঠা নম্বর। wkhtmltopdf দিয়ে তৈরি (`TransactionController::cashPdf()`); আগে Cash Overview-এর Download শুধু একটি প্রিন্ট পেজ খুলত।
- Medicine ড্যাশবোর্ডের জন্য তারিখ ইনডেক্স (মাইগ্রেশন Version20261205180000): `medicine_sales`, `account_purchase`, `Expenditure`, `medicine_stock`। শুধু যোগ, টেবিল লক না করে তৈরি হয়।
- Symfony dev bar-এর ফাইল লিংক (কন্ট্রোলার, টেমপ্লেট) VS Code-এ খোলে (`framework.ide`, শুধু dev)।
- `docs/sql/live-database-updates.sql`: সার্ভারে ডিপ্লয়ের জন্য একটি সাধারণ SQL ফাইল, যেখানে লাইভ ডাটাবেসের সব পরিবর্তন ক্রমানুসারে ও বর্ণনাসহ আছে (০ যাচাই, ১ medicine_stock_history, ২ account_cash_flow, ৩ ড্যাশবোর্ড ইনডেক্স, ৪ ডিপ্লয়, ৫ ক্যাশ ফ্লো ব্যাকফিল, ৬ স্টক লেজার ওপেনিং)। বারবার চালানো নিরাপদ; নতুন পরিবর্তন এর শেষে যোগ হবে।

#### পরিবর্তন

- মাইগ্রেশন `migrations/Version20261205000000.php`: `medicine_stock_history`-এ উৎস লাইন, গুদাম ও ব্যবহারকারীর সংযোগ `ON DELETE CASCADE` থেকে `ON DELETE SET NULL` করা হয়েছে, তাই কোনো লাইন মুছলেও তার লেজার সারি থেকে যায়। শুধু এই টেবিলটি বদলেছে।

- Cash Overview, Cash Summary ও MIS Reports এখন ক্যাশ, ব্যাংক, মোবাইল ও হিসাব-হেডের অঙ্ক ক্যাশ ফ্লো লেজার থেকে নেয় (দ্রুত: প্রায় ৬ সেকেন্ডের বদলে প্রায় ০.০৩ সেকেন্ড)। ব্যাংক ও মোবাইল টেবিলে এখন "Unassigned" সারি আছে, তাই প্রতিটি টেবিলের যোগফল তার পদ্ধতির মোটের সমান; ঋণাত্মক শেষের পরিমাণও দেখা যায়। যেসব দোকানের লেজার এখনো তৈরি হয়নি, সেগুলো পুরনো কোয়েরি ব্যবহার করে।
- ব্যালেন্স ট্রান্সফার এন্ট্রি: From ও To এখন Cash / Bank / Mobile ট্যাবসহ কার্ড, শুধু বাছাই করা পদ্ধতির হিসাবের ঘর দেখায়; Amount ও Remark তৃতীয় কার্ডে।
- Accounting Configuration ফর্ম General ও Print অংশে সাজানো হয়েছে।
- Medicine ড্যাশবোর্ড: Balance ও Expense কার্ড এখন ক্যাশ ফ্লো লেজার থেকে আসে; লেজার না থাকলে বা ইউজার ফিল্টার থাকলে আগের কোয়েরি।
- Medicine ড্যাশবোর্ড ১৩–২৩ সেকেন্ডের বদলে প্রায় ০.৫ সেকেন্ডে লোড হয়: নতুন ইনডেক্স, এবং দৈনিক / ঘণ্টাভিত্তিক / মাসিক বিক্রির কোয়েরি `YEAR()` / `MONTH()` / `DAY()`-এর বদলে তারিখের সীমা দিয়ে ফিল্টার করে। ফলাফল একই।

- সবচেয়ে বড় দোকানে পেজ দ্রুত হয়েছে (৩ বার লোডের মধ্যমা, আউটপুট একই): Cash মাসিক রিপোর্ট ৯২ সেকেন্ড → ০.৪৪ সেকেন্ড; Hand cash ৮.৭ → ০.৪২ সেকেন্ড; All account cash ৯.২ → ০.৬২ সেকেন্ড; Account sales তালিকা ৮.৮ → ০.৫০ সেকেন্ড; Medicine বিক্রয় তালিকা ২৭০ → ২৪ মিলিসেকেন্ড; Medicine বিক্রয়-আইটেম তালিকা ৩৩৪ → ৩১ মিলিসেকেন্ড; HMS ইনভয়েস তালিকা ১.৪ → ০.৬৮ সেকেন্ড। প্রতিটি POS বিক্রয়ের লুকানো পড়া প্রায় ৪.১ সেকেন্ড → ০.২৪ সেকেন্ড। পরিকল্পনা, সব হিসাব ও পরের ধাপ: `docs/plans/query-performance.md`।
  - `AccountCash`, `account_sales`, `medicine_sales`, `medicine_sales_item`, `medicine_purchase`, `account_purchase`, `hms_invoice` ও `Customer` টেবিলে ২৪টি যৌগিক ইনডেক্স (দোকান + process/পদ্ধতি/গ্রাহক + তারিখ) (মাইগ্রেশন `Version20261206090000`, এনটিটিতে `#[ORM\Index]`, `docs/sql/live-database-updates.sql`-এর ৭ নম্বর ধাপ)। শুধু যোগ করা, চালু অবস্থায় তৈরি হয়; +২.৫ GB।
  - Accounting, Medicine ও Hospital-এর ২৩টি SQL রিপোর্ট কোয়েরি এখন `MONTHNAME()` / `YEAR()`-এর বদলে তারিখের সীমা দিয়ে ফিল্টার করে (নতুন `App\Tool\Service\SqlDateRange`), তাই ইনডেক্স কাজে লাগে।
  - মাসিক ও বার্ষিক ক্যাশ রিপোর্ট প্রতিদিন / প্রতিমাসে পুরো ইতিহাস যোগ না করে ২টি কোয়েরিতে শুরুর ব্যালেন্স পড়ে (`AccountCashRepository::openingBalanceGroupSeries()`)।
  - `AccountCashRepository::openingBalance()` এখন ইনডেক্স হিন্টসহ নেটিভ SQL (MySQL ধীর ইনডেক্স বেছে নিচ্ছিল)।
  - Medicine বিক্রয়-আইটেম তালিকা প্রতিটি সারির বিক্রয় ও ওষুধ সারির সঙ্গেই লোড করে (৭১ → ৪৬ কোয়েরি)।
  - প্রোডাকশনে Doctrine-এর কোয়েরি ও রেজাল্ট ক্যাশ এখন ক্যাশ পুল ব্যবহার করে (`config/packages/doctrine.yaml`); আগে প্রতিটি রিকোয়েস্টে DQL আবার পার্স হতো।
- Hospital ইনভয়েস খোঁজা: তৈরি ও রিলিজের তারিখের ফিল্টার এখন `LIKE 'Y-m-d%'`-এর বদলে তারিখের সীমা ব্যবহার করে; কর্মচারীর তালিকা নাম অনুযায়ী সাজানো।

- কোয়েরি গতি, দ্বিতীয় ধাপ (সবচেয়ে বড় দোকান, ৩ বার লোডের মধ্যমা; বিস্তারিত `docs/plans/query-performance.md`-এ): HMS report process ২.১ → ০.৬৩ সেকেন্ড; Account sales তালিকা ০.৫০ → ০.০৬ সেকেন্ড; Medicine বিক্রয় ও বিক্রয়-আইটেম তালিকার `?page=2` ০.৩৩ ও ৮.৭ সেকেন্ড → প্রায় ০.০২ সেকেন্ড; All account cash ০.৬২ → ০.৩৩ সেকেন্ড; Hand cash ০.৪২ → ০.২৯ সেকেন্ড; HMS ইনভয়েস তালিকা ০.৬৮ → ০.৪৯ সেকেন্ড।
  - Account sales-এর "process head" ও "created by" ড্রপডাউন এখন সব বিক্রয় গ্রুপ না করে ইনডেক্সে খুঁজে দোকানের আলাদা মানগুলো পড়ে (নতুন `App\Tool\Service\SkipScan`)।
  - ক্যাশ তালিকার গণনা join ছাড়াই সরাসরি `transactionMethod` দিয়ে ফিল্টার করে।
  - HMS রিপোর্ট তালিকা `DISTINCT` ছাড়া পেজ করে; টেস্টের ড্রপডাউন টেস্ট কোড অনুযায়ী সাজানো।
  - Business ইনভয়েস new/edit শুধু distribution ফর্মে (একমাত্র যেটিতে তালিকা আছে) কাস্টমার লোড করে, তাও শুধু id ও নাম (দোকান ৯৮: ০.৫৩ → ০.০৪ সেকেন্ড)।
  - Business, Inventory, DoctorPrescription, Hospital ও Restaurant-এর আরও ২৭টি SQL রিপোর্ট `YEAR()` / `MONTHNAME()` / `MONTH()`-এর বদলে তারিখের সীমা দিয়ে ফিল্টার করে (নতুন `SqlDateRange::monthNumber()`)।
  - হাসপাতালের ৩টি ইনডেক্স (মাইগ্রেশন `Version20261207090000`, `docs/sql/live-database-updates.sql`-এর ধাপ ৮)।

- Business মডিউলের গতি (দোকান ৯৮, ৬,৫০০ কাস্টমার): Accounting → Business → Sales receive ২.৯ সেকেন্ড / ১৯,৪৭৪ কোয়েরি → ০.৬৭ সেকেন্ড / ১৯ কোয়েরি; Business store তালিকা ও store ledger ০.৬৫ → ০.০৭ সেকেন্ড; Sales DSR রিপোর্ট ০.৮০ → ০.২৮ সেকেন্ড।
  - ৭টি ফর্মের কাস্টমার সিলেক্ট বক্স প্রতিটি কাস্টমারের অ্যাকাউন্ট হেড ও ভেন্ডর একই কোয়েরিতে লোড করে (`CustomerRepository::withInverseOneToOnes()`); আগে প্রতিটি কাস্টমারে আরও ৩টি কোয়েরি লাগত।
  - Store, store ledger ও রিপোর্টের কাস্টমার তালিকা এবং ইনভয়েসের কাস্টমার তালিকা শুধু id ও নাম লোড করে (`CustomerRepository::findIdNameList()`)।

#### সংশোধন

- ব্যালেন্স ট্রান্সফার অনুমোদন করলে আর "Undefined property `$branches`" ত্রুটি হয় না: `AccountBalanceTransfer` এবং তার ক্যাশ ও ট্রানজ্যাকশন লেখার কোড থেকে অব্যবহৃত ব্রাঞ্চ কোড সরানো হয়েছে।
- Cash Flow Ledger: ধরন ফিল্টার এখন সারসংক্ষেপ টেবিলের জমা ও খরচেও কাজ করে (আগে শুধু একটি হিসাবের লেজারে কাজ করত)।

- Hospital ইনভয়েস খোঁজা: তৈরি ও রিলিজ দুই তারিখ দিলে দ্বিতীয়টি আর প্রথমটিকে মুছে দেয় না (দুটি একই `:created` প্যারামিটার ব্যবহার করত)।

- Medicine বিক্রয় ও বিক্রয়-আইটেম তালিকা: ডিফল্ট (আজকের) তালিকার দ্বিতীয় পেজে গেলে আর তারিখ বাদ পড়ে দোকানের পুরো ইতিহাস দেখায় না।
- Medicine বিক্রয় খোঁজা: ইনভয়েস, নাম, মোবাইল, প্রসেস ও অঙ্ক এখন কোয়েরিতে সরাসরি না বসিয়ে প্যারামিটার হিসেবে পাঠানো হয় (SQL injection)।

- Business স্টক: "Delete" (সব স্টক আইটেম) আর সাধারণ GET লিংকে চলে না। আগে `/business/stock/all-stock-delete`-এ যেকোনো অনুরোধ (প্রিফেচ, ক্রলার, ছবির ট্যাগ) দোকানের সব পণ্য মুছে দিত। এখন এটি CSRF টোকেন ও নিশ্চিতকরণ প্রশ্নসহ একটি POST ফর্ম, শুধু `ROLE_DOMAIN`-এর জন্য (আগে কোনো রোল যাচাই ছিল না)। GET অনুরোধ ফিরিয়ে দেওয়া হয়, কিছু মোছে না।
- Business স্টক: "Reset" (`/business/stock-reset`), যা প্রতিটি আইটেমের ক্রয়, রিটার্ন ও সমন্বয়ের মোট আবার হিসাব করে, একই সুরক্ষা পেয়েছে: CSRF টোকেন ও নিশ্চিতকরণ প্রশ্নসহ POST ফর্ম, শুধু `ROLE_DOMAIN`, এবং শেষ হলে একটি বার্তা।
- Business (এবং Accounting → Business): আরও ৮০টি রুট, যেগুলো সাধারণ GET-এ ডেটা বদলাত - মুছে ফেলা, অনুমোদন, স্ট্যাটাস বদল, "new" (যা একটি খসড়া তৈরি করে), ইনলাইন আপডেট, বারকোড যোগ, গ্রুপ অনুমোদন/সংশোধন, কমিশন প্রসেস - এখন শুধু CSRF টোকেনসহ চলে। তাই শুধু URL লোড করলে (প্রিফেচ, ক্রলার, অন্য সাইটের লিংক বা ছবি) কিছুই হয় না। তালিকাটি `App\Security\WriteRouteGuard`-এ আছে। বোতামগুলো আগের মতোই কাজ করে: `base.html.twig` `assets/js/write-guard.js` লোড করে, যা একই সাইটের প্রতিটি AJAX অনুরোধে টোকেনটি `X-CSRF-Token` হেডারে যোগ করে, এবং এসব রুটের সাধারণ লিংকে ক্লিক করলে টোকেনসহ POST হিসেবে পাঠায়। এমন URL সরাসরি খুললে একটি বার্তাসহ আগের পেজে ফিরে যায়; টোকেন ছাড়া AJAX অনুরোধ 403 পায়।
- Business ইনভয়েস: Done, Delivered বা Canceled ইনভয়েসের এডিট URL খুললে সেটি আর আবার খোলা হয় না। শেষ হওয়া ইনভয়েসকে দেখার পেজে পাঠানোর যাচাইটি ইনভয়েসকে "Created" করার পরে চলত, তাই কখনো মিলত না: ইনভয়েসের পরিমাণ স্টকে ফিরে যেত, কিন্তু হিসাবের এন্ট্রি থেকে যেত। খোলা ইনভয়েস (Hold, Created, Revised, Quotation, In-progress, Condition) আগের মতোই এডিটের জন্য খোলে।
- কনসোল কমান্ড `app:business:invoice-accounting-dedupe` সেই Business ইনভয়েসগুলোর বাড়তি "Sales" হিসাবের সারি সরায়, যেগুলো রিভার্স ছাড়াই একাধিকবার অনুমোদিত হয়েছিল (লোকাল কপিতে ১৩৭টি ইনভয়েস), ফলে বিক্রয়টি গ্রাহকের ব্যালান্সে ও ক্যাশে ২-৪ বার গোনা হত। প্রতিটি ইনভয়েসে বর্তমান মোটের সাথে মেলা সারিটি রাখা হয়; সরানো সারির ক্যাশ ক্যাশ ফ্লো লেজারের মাধ্যমে বাদ যায় এবং গ্রাহকের পরের সংরক্ষিত ব্যালান্স ঠিক করা হয়। যেসব গ্রাহকের ব্যালান্স শূন্যের নিচে নেমে যেত, তাদের হাতে যাচাইয়ের জন্য রেখে দেওয়া হয়। `--execute` না দিলে ড্রাই রান (ট্রানজ্যাকশনে কাজ করে রোলব্যাক); `--report` পরিকল্পনাটি CSV হিসেবে লেখে। `docs/sql/live-database-updates.sql`-এর ধাপ ৯।

#### যাচাই

- রোলব্যাক করা ট্রানজ্যাকশনের ভেতরে আসল ডেটায় পরীক্ষা:
  - বিক্রয় যোগ, সম্পাদনা ও মোছা;
  - ১১ লাইনের একটি ক্রয় অনুমোদন;
  - অ্যাডজাস্টমেন্ট অনুমোদন;
  - POS-এর SQL পথ;
  - শুরু ও শেষের স্টকের ধারাবাহিকতা অটুট।
- ব্রাউজারে:
  - একটি POS বিক্রয়, একটি ড্যামেজ যোগ ও মোছা, এবং একটি অ্যাডজাস্টমেন্ট অনুমোদন প্রতিটিই সঠিক সারি লিখেছে;
  - ফিল্টার, পেজিং ও স্টোর যাচাইসহ Stock Ledger পেজ।
- একটি স্টোরের ব্যাকফিল ড্রাই রান: ১৬,০৪১টি ওষুধ, ২৪ লাখ সারি; মাত্র ২২টি ওষুধে `reconcile` সারি দরকার। ম্যাপিং যাচাই: ৩৪০টি এনটিটি বৈধ; `lint:container` ঠিক আছে।
- ক্যাশ ফ্লো লেজার: ১৫৪, ৩০৩, ৮৬ ও ১১৯ নম্বর দোকানে ব্যাকফিল করা হয়েছে, প্রতিটি লেজার AccountCash-এর সমান এবং মেলানোর কিছু নেই; রোলব্যাক করা ট্রানজ্যাকশনে ১৪টি লেখার পরীক্ষা (যোগ, সম্পাদনা, স্থানান্তর, মোছা, ক্যাসকেড, রিভার্স) পাস করেছে; দ্বিতীয় জন লেজারের লকের জন্য অপেক্ষা করে এবং সঠিক শুরুর পরিমাণ পড়ে। ১৫৪ নম্বর দোকানের Cash Overview আগের মতোই একই মোট দেখায় (১,৫২৬,২২০)।
- কোয়েরি গতির কাজ: বদলানো প্রতিটি পেজ আগের মতো একই HTML দেয় (শুধু হাসপাতালের কর্মচারী তালিকা এখন নাম অনুযায়ী সাজানো); নতুন শুরুর ব্যালেন্সের কোড ৬টি বড় দোকানে ১,১০৪টি যাচাইয়ে পুরনোটির সমান (০টি পার্থক্য); পুরনো ও নতুন তারিখ-সীমার SQL একই সারি দেয়; binlog-এ পরীক্ষা চালানোর সময় কোনো ডেটা লেখা হয়নি; ম্যাপিং যাচাই ৩৪২টি বৈধ; স্কিমা ডিফে নতুন কোনো ইনডেক্স নেই।

- কোয়েরি গতির দ্বিতীয় ধাপ: মাপা প্রতিটি পেজ প্রথম ধাপের মতো একই HTML দেয়, শুধু Medicine-এর `?page=2` পেজ (এখন আজকের তালিকা) এবং HMS রিপোর্ট (একই লাইন; একটি ইনভয়েসের ভেতরের লাইনের ক্রম ও টেস্ট ড্রপডাউনের ক্রম) ছাড়া। নতুন ড্রপডাউন ৬০টি বড় দোকানে আগের কোয়েরির সমান। ম্যাপিং যাচাই: ৩৪২টি এনটিটি বৈধ; `lint:container` ঠিক আছে।
- Business মডিউল: পড়ার জন্য ৭০টি Business পেজ আগের মতো একই HTML দেয়, শুধু একই নামের কাস্টমারের ক্রম ও DSR-এর executive তালিকা (এখন নাম অনুযায়ী) ছাড়া; লোড করার সময় binlog-এ কোনো লেখা দেখা যায়নি।


## 2026-12-01

### English

#### Added

- New entity `MedicineStockHistory` (table `medicine_stock_history`): the Medicine module's version of `business_stock_history`, one row per stock movement with opening and closing quantities. It links to the medicine, purchase item, purchase return item, sales item, sales return, damage, transfer item, stock adjustment and warehouse, and has an adjustment quantity. Created by the migration `migrations/Version20261201000000.php`, which only adds the new table.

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
- In the collapsed sidebar the menu toggle stays in its 64px column when you point at it. Before, its row widened for the fly-out and the button slid over the page.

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
- Pages that crashed with a 500 error now load:
  - Customer and payment pages with a comment box (5 templates): they embedded a FOSCommentBundle widget that the new app doesn't have. The widget is removed.
  - User group new/edit: the shared form layout `partials/form.elements.html.twig` used the `spaceless` tag that Symfony 8's Twig dropped; it now uses `apply spaceless`.
  - Accounting purchase overview (Business, Hospital, Hotel, Medicine): `accountPurchaseOverview()` now accepts either the user or the business.
  - Accounting sales lists (Business, Hospital, Hotel, Medicine): the templates now read the fields the query returns, so the customer, mobile, method and invoice columns show data (the old app showed them blank).
  - Customer Outstanding: the query now returns the customer address the page shows.
  - Customer Ledger (Hotel and two Business pages): the result is no longer read twice.
  - Accounting → Config: the Business Mode field was rendered twice.
  - Business Balance Sheet: a stray line queried fields `Transaction` doesn't have (also broken in the old app).
- Signed-out visitors are sent to the login page instead of a 500 error on `/tutor`, `/webtheme/`, `/mobiletheme/`, `/system-users/group/list`, `/profile` and the two customer ledger lookups. The lookups also answer "0 Taka" when no customer is given.
- Security:
  - The Customer Ledger search finds customers in your own business only. It used to match the mobile number across all businesses.
  - The three one-off data migration pages (`/accounting/migration-vendor`, `-purchase`, `-sales`) now need a super-admin. Opening one used to run a migration over every business.
- Login on the live site (behind Cloudflare) no longer triggers Chrome's "This site doesn't support a secure connection" warning. Symfony now trusts the proxy's X-Forwarded-Proto/For/Port headers, so redirects stay on `https://` (`config/packages/framework.yaml`; override the trusted proxies with `SYMFONY_TRUSTED_PROXIES`).
- Second audit round, 24 more pages that returned a 500 now load:
  - Accounting: Hotel purchase outstanding, both balance-sheet reports (now the income statement their template expects), expenditure purchase details, salary amount, Transactions (shows the balance sheet), vendor ledger.
  - Business / Inventory / POS: POS stock items, invoice conditions (falls back to the general template), stock history item details, item type grouping, online-sales customers; `/inventory/results` (an unused page needing a missing plugin) now goes to the dashboard.
  - Hospital / Medicine: sales summary, Drug Company list, medicine details, Medicine Particular list, purchase-vendor-sales report (now lists vendors); the brand stock sales-price report uses the right quantity column.
  - Shared pages: menu modify, template customize, association members, footer settings, agents, `/vendor`, current-month attendance, widget resizing; `/website/galleryimage/` goes to your own gallery list.
- Security: the purchase serial-number generation pages (`/inventory/purchase-simple/serial` and the purchase "update serial" action) now need a super-admin. Opening them inserted serial rows again without a duplicate check.

### বাংলা

#### সংযোজন

- নতুন এনটিটি `MedicineStockHistory` (টেবিল `medicine_stock_history`): `business_stock_history`-এর মেডিসিন মডিউল সংস্করণ, প্রতিটি স্টক চলাচলে একটি সারি, শুরুর ও শেষের পরিমাণসহ। এটি ওষুধ, ক্রয় আইটেম, ক্রয় রিটার্ন আইটেম, বিক্রয় আইটেম, বিক্রয় রিটার্ন, ড্যামেজ, ট্রান্সফার আইটেম, স্টক অ্যাডজাস্টমেন্ট ও গুদামের সাথে যুক্ত, এবং এতে অ্যাডজাস্টমেন্টের পরিমাণ আছে। মাইগ্রেশন `migrations/Version20261201000000.php` টেবিলটি তৈরি করে; এটি শুধু নতুন টেবিল যোগ করে।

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
- ছোট সাইডবারে মেনু টগল বাটনে মাউস রাখলেও সেটি ৬৪px কলামেই থাকে। আগে পপ-আউটের জন্য সারিটি চওড়া হয়ে বাটনটি পেজের ওপর সরে যেত।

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
- যেসব পেজ 500 ত্রুটি দিত সেগুলো এখন খোলে:
  - কমেন্ট বক্সসহ কাস্টমার ও পেমেন্ট পেজ (৫টি টেমপ্লেট): এগুলোতে FOSCommentBundle-এর উইজেট ছিল, যা নতুন অ্যাপে নেই। উইজেটটি সরানো হয়েছে।
  - ইউজার গ্রুপ নতুন/সম্পাদনা: শেয়ার করা ফর্ম লেআউট `partials/form.elements.html.twig`-এ `spaceless` ট্যাগ ছিল, যা Symfony 8-এর Twig-এ নেই; এখন `apply spaceless` ব্যবহার করে।
  - অ্যাকাউন্টিং ক্রয় সারসংক্ষেপ (Business, Hospital, Hotel, Medicine): `accountPurchaseOverview()` এখন ইউজার বা ব্যবসা দুটোই নেয়।
  - অ্যাকাউন্টিং বিক্রয় তালিকা (Business, Hospital, Hotel, Medicine): টেমপ্লেট এখন কোয়েরির ফেরত দেওয়া ফিল্ড পড়ে, তাই কাস্টমার, মোবাইল, পদ্ধতি ও ইনভয়েস কলামে তথ্য দেখায় (পুরনো অ্যাপে ফাঁকা থাকত)।
  - Customer Outstanding: কোয়েরি এখন পেজে দেখানো কাস্টমারের ঠিকানা দেয়।
  - Customer Ledger (Hotel ও Business-এর দুটি পেজ): ফলাফল আর দুবার পড়া হয় না।
  - Accounting → Config: Business Mode ফিল্ড দুবার দেখানো হচ্ছিল।
  - Business Balance Sheet: একটি ভুল লাইন `Transaction`-এ নেই এমন ফিল্ড খুঁজত (পুরনো অ্যাপেও ভাঙা ছিল)।
- লগইন না করা ভিজিটর `/tutor`, `/webtheme/`, `/mobiletheme/`, `/system-users/group/list`, `/profile` ও দুটি কাস্টমার লেজার লুকআপে 500 ত্রুটির বদলে লগইন পেজে যায়। কাস্টমার না দিলে লুকআপ "0 Taka" দেখায়।
- নিরাপত্তা:
  - Customer Ledger সার্চ এখন শুধু নিজের ব্যবসার কাস্টমার খোঁজে। আগে সব ব্যবসা জুড়ে মোবাইল নম্বর মেলাত।
  - তিনটি এককালীন ডেটা মাইগ্রেশন পেজ (`/accounting/migration-vendor`, `-purchase`, `-sales`) এখন শুধু সুপার-অ্যাডমিন খুলতে পারেন। আগে যেকোনো পেজ খুললে সব ব্যবসার ওপর মাইগ্রেশন চলত।
- লাইভ সাইটে (Cloudflare-এর পেছনে) লগইনের পর Chrome-এর "This site doesn't support a secure connection" সতর্কতা আর আসে না। Symfony এখন প্রক্সির X-Forwarded-Proto/For/Port হেডার বিশ্বাস করে, তাই রিডাইরেক্ট `https://`-এ থাকে (`config/packages/framework.yaml`; বিশ্বস্ত প্রক্সি বদলাতে `SYMFONY_TRUSTED_PROXIES`)।
- অডিটের দ্বিতীয় ধাপ, 500 ত্রুটি দেওয়া আরও 24টি পেজ এখন খোলে:
  - Accounting: Hotel purchase outstanding, দুটি balance-sheet রিপোর্ট (এখন টেমপ্লেটের প্রত্যাশিত income statement), expenditure purchase details, salary amount, Transactions (balance sheet দেখায়), vendor ledger।
  - Business / Inventory / POS: POS stock items, invoice conditions (general টেমপ্লেটে ফিরে যায়), stock history item details, item type grouping, online-sales customers; `/inventory/results` (অব্যবহৃত পেজ, প্লাগইন নেই) এখন ড্যাশবোর্ডে যায়।
  - Hospital / Medicine: sales summary, Drug Company তালিকা, medicine details, Medicine Particular তালিকা, purchase-vendor-sales রিপোর্ট (এখন ভেন্ডর তালিকা দেখায়); brand stock sales-price রিপোর্ট সঠিক quantity কলাম ব্যবহার করে।
  - শেয়ার্ড পেজ: menu modify, template customize, association members, footer settings, agents, `/vendor`, current-month attendance, widget resizing; `/website/galleryimage/` নিজের গ্যালারি তালিকায় যায়।
- নিরাপত্তা: পারচেজ সিরিয়াল নম্বর তৈরির পেজ (`/inventory/purchase-simple/serial` ও পারচেজের "update serial") এখন শুধু সুপার-অ্যাডমিন খুলতে পারেন। আগে খুললেই ডুপ্লিকেট যাচাই ছাড়া আবার সিরিয়াল রো যোগ হতো।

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
