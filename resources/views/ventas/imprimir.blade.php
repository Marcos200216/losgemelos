@once
@push('scripts')
<script>
document.addEventListener('click', function (e) {
    var a = e.target.closest('a[data-imprimir]');
    if (!a) return;
    e.preventDefault();

    var viejo = document.getElementById('marco-ticket');
    if (viejo) viejo.remove();

    var marco = document.createElement('iframe');
    marco.id = 'marco-ticket';
    marco.style.cssText = 'position:fixed;right:0;bottom:0;width:0;height:0;border:0';
    marco.onload = function () {
        marco.contentWindow.focus();
        marco.contentWindow.print();
    };
    marco.src = a.href;
    document.body.appendChild(marco);
}, true);
</script>
@endpush
@endonce