{{-- Marks the blocks of the page that rise in one after another (CSS in partials/page-loader.blade.php).
     It looks at what is on screen when the page arrives and walks the page in reading order: a block with a box of its own (card, panel, table, image)
     rises as one piece; a plain layout wrapper is looked into, so its blocks rise one by one. A big filter form is looked into too.
     Blocks below the fold are left alone, so the sequence stays short. Nothing happens for people who ask for reduced motion. --}}
<script>
(function () {
    var main = document.getElementById('main');
    if (!main || !window.matchMedia || matchMedia('(prefers-reduced-motion: reduce)').matches || document.documentElement.dataset.motion === 'off') return;
    var vh = window.innerHeight || 800, targets = [];
    var LEAF = /^(H[1-6]|P|TABLE|IMG|SVG|CANVAS|VIDEO|IFRAME|PRE|BLOCKQUOTE|HR|BUTTON|A|INPUT|SELECT|TEXTAREA|LABEL|SPAN|SMALL)$/;
    function hasBox(cs) {
        return (parseFloat(cs.borderTopWidth) > 0 && cs.borderTopStyle !== 'none') || (cs.backgroundColor !== 'rgba(0, 0, 0, 0)' && cs.backgroundColor !== 'transparent') || cs.boxShadow !== 'none' || cs.backgroundImage !== 'none';
    }
    function walk(el, depth) {
        for (var i = 0; i < el.children.length; i++) {
            var c = el.children[i], tag = c.tagName;
            if (tag === 'SCRIPT' || tag === 'STYLE' || tag === 'TEMPLATE' || tag === 'NOSCRIPT' || c.hasAttribute('hidden') || c.getAttribute('aria-hidden') === 'true') continue;
            var cs = getComputedStyle(c);
            if (cs.display === 'none' || cs.position === 'fixed' || cs.position === 'absolute' || cs.visibility === 'hidden') continue;
            var r = c.getBoundingClientRect();
            if (r.height < 4 || r.top > vh * 1.1) continue;
            var kids = c.children.length, nested = depth < 6 && kids >= 1 && !LEAF.test(tag);
            if (nested && hasBox(cs) && !(tag === 'FORM' && kids >= 4)) nested = false;   // a card or panel moves as one piece
            if (nested) walk(c, depth + 1); else targets.push(c);
        }
    }
    walk(main, 0);
    var step = Math.min(0.06, 1.2 / Math.max(targets.length, 1));
    targets.forEach(function (el, n) { el.setAttribute('data-rise', ''); el.style.setProperty('--rd', (n * step).toFixed(2) + 's'); });
    window.addEventListener('pageshow', function (e) { if (e.persisted) targets.forEach(function (el) { el.removeAttribute('data-rise'); }); });
})();
</script>