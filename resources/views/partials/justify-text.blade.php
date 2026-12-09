{{-- Justified body text on site pages (straight left AND right edges).
     Done in JS, not CSS, on purpose: only paragraphs / list items that are
     currently left-aligned get justified. Anything a page centers (hero text,
     buttons, chips, CTA boxes) and all headings stay exactly as they are.
     Skips nav/buttons/labels/tables/forms, cards (li holding a heading) and
     narrow boxes under 280px where justify would leave big gaps.
     Line breaks don't change with justify, so no layout shift.
     Blog posts use CSS instead (blogs/show.blade.php). --}}
<script>
(function(){function j(){document.querySelectorAll('.content-area :is(p,li,dd,blockquote), main :is(p,li,dd,blockquote)').forEach(function(el){if(el.closest('nav,button,label,table,form')||el.querySelector('h1,h2,h3,h4,h5,h6'))return;var t=getComputedStyle(el).textAlign;if((t==='start'||t==='left')&&el.clientWidth>=280)el.style.textAlign='justify';});}if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',j);else j();})();
</script>
