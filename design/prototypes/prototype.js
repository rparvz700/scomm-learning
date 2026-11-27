/* Prototype behaviour: theme (light/dark/OS) and language (English/Bangla). Not production code. */
(function () {
  var root = document.documentElement;
  var DICT = {
    'nav.home': ['Home', 'হোম'], 'nav.browse': ['Browse', 'ব্রাউজ'], 'nav.my': ['My learning', 'আমার শিক্ষা'],
    'nav.studio': ['Instructor studio', 'ইনস্ট্রাক্টর স্টুডিও'],
    'search.ph': ['Search courses, sessions and surveys', 'কোর্স, সেশন ও সার্ভে খুঁজুন'],
    'welcome': ['Welcome back', 'আবার স্বাগতম'],
    'home.sub': ['You have 2 items due this month and 1 session tomorrow.', 'এই মাসে আপনার ২টি কাজের সময়সীমা এবং আগামীকাল ১টি সেশন আছে।'],
    'cta.my': ['Go to My learning', 'আমার শিক্ষায় যান'],
    'sec.continue': ['Continue learning', 'শেখা চালিয়ে যান'], 'sec.assigned': ['Assigned to you', 'আপনার জন্য নির্ধারিত'],
    'sec.recommended': ['Recommended for the Network department', 'নেটওয়ার্ক বিভাগের জন্য প্রস্তাবিত'],
    'sec.paths': ['Your learning paths', 'আপনার লার্নিং পাথ'], 'link.all': ['See all', 'সব দেখুন'],
    'pill.mandatory': ['Mandatory', 'বাধ্যতামূলক'], 'pill.new': ['New', 'নতুন'], 'pill.updated': ['Updated', 'হালনাগাদ'],
    'btn.resume': ['Resume', 'চালিয়ে যান'], 'btn.enroll': ['Enroll', 'ভর্তি হন'],
    'th.item': ['Item', 'বিষয়'], 'th.type': ['Type', 'ধরন'], 'th.due': ['Due', 'সময়সীমা'], 'th.status': ['Status', 'অবস্থা'],
    'tab.overview': ['Overview', 'সংক্ষিপ্ত বিবরণ'], 'tab.qa': ['Q&A', 'প্রশ্নোত্তর'], 'tab.notes': ['Notes', 'নোট'],
    'tab.announcements': ['Announcements', 'ঘোষণা'], 'tab.reviews': ['Reviews', 'রিভিউ'],
    'course.content': ['Course content', 'কোর্সের বিষয়বস্তু'], 'course.learn': ['What you will learn', 'আপনি যা শিখবেন']
  };

  function setLang(l) {
    root.lang = l;
    try { localStorage.setItem('summit-lang', l); } catch (e) {}
    var i = l === 'bn' ? 1 : 0;
    document.querySelectorAll('[data-i18n]').forEach(function (el) { var d = DICT[el.dataset.i18n]; if (d) el.textContent = d[i]; });
    document.querySelectorAll('[data-i18n-ph]').forEach(function (el) { var d = DICT[el.dataset.i18nPh]; if (d) el.placeholder = d[i]; });
    var b = document.getElementById('lang-toggle'); if (b) b.textContent = l === 'bn' ? 'English' : 'বাংলা';
  }

  function effectiveTheme() {
    return root.dataset.theme || (window.matchMedia && matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light');
  }
  function paintThemeButton() {
    var b = document.getElementById('theme-toggle'); if (!b) return;
    var dark = effectiveTheme() === 'dark';
    b.innerHTML = '<i class="la ' + (dark ? 'la-sun' : 'la-moon') + '"></i>';
    b.setAttribute('aria-label', dark ? 'Switch to light mode' : 'Switch to dark mode');
    b.setAttribute('aria-pressed', dark ? 'true' : 'false');
  }
  function setTheme(t) {
    root.dataset.theme = t;
    try { localStorage.setItem('summit-theme', t); } catch (e) {}
    paintThemeButton();
  }

  document.addEventListener('DOMContentLoaded', function () {
    paintThemeButton();
    var tb = document.getElementById('theme-toggle'); if (tb) tb.addEventListener('click', function () { setTheme(effectiveTheme() === 'dark' ? 'light' : 'dark'); });
    var lb = document.getElementById('lang-toggle'); if (lb) lb.addEventListener('click', function () { setLang(root.lang === 'bn' ? 'en' : 'bn'); });
    if (root.lang === 'bn') setLang('bn');
    if (window.matchMedia) matchMedia('(prefers-color-scheme: dark)').addEventListener('change', paintThemeButton);
  });
})();
