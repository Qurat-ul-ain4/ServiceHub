(function ($) {
    'use strict';

    if (!$) return;

    const $cards = $('.service-item');
    const $search = $('#serviceSearch');
    let activeCategory = '';

    function filterServices() {
        const query = ($search.val() || '').toLowerCase().trim();
        let visible = 0;
        $cards.each(function () {
            const $card = $(this);
            const matchesText = !query || ($card.data('search') || '').includes(query);
            const matchesCategory = !activeCategory || String($card.data('category')) === activeCategory;
            const show = matchesText && matchesCategory;
            $card.toggleClass('d-none', !show);
            if (show) visible += 1;
        });
        $('#noServiceMatch').toggleClass('d-none', visible > 0 || $cards.length === 0);
    }

    $search.on('input', filterServices);

    $('[data-category-filter]').on('click', function () {
        activeCategory = String($(this).data('category-filter'));
        $('[data-category-filter]').removeClass('active');
        $(this).addClass('active');
        filterServices();
        document.querySelector('#services')?.scrollIntoView({ behavior: 'smooth', block: 'start' });
    });

    $('#clearCategoryFilter').on('click', function () {
        activeCategory = '';
        $('[data-category-filter]').removeClass('active');
        filterServices();
    });

    function toggleProviderFields() {
        const isProvider = $('#role').val() === 'provider';
        $('#providerFields').toggle(isProvider);
        $('#business_name').prop('required', isProvider);
    }
    $('#role').on('change', toggleProviderFields);
    toggleProviderFields();

    $('[data-toggle-password]').on('click', function () {
        const $input = $($(this).data('toggle-password'));
        const visible = $input.attr('type') === 'password';
        $input.attr('type', visible ? 'text' : 'password');
        $(this).attr('aria-label', visible ? 'Hide password' : 'Show password')
            .find('i').toggleClass('bi-eye bi-eye-slash');
    });

    $('.fade-in').each(function (index) {
        $(this).css('animation-delay', Math.min(index * 80, 320) + 'ms');
    });
})(window.jQuery);
