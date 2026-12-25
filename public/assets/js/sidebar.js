/*
 * Sidebar behaviour for the config-driven menu (see App\Support\Navigation\MenuBuilder).
 * The server already renders the right items as active/open; this file only adds interaction:
 *  - accordion submenus (one open per level, animated, with aria-expanded kept in sync)
 *  - mobile drawer closes on link tap and on Escape
 *  - the active link is scrolled into view
 * Desktop collapse/expand and the mobile toggle button come from the theme's script.js.
 */
(function ($) {
    'use strict';

    var $menu = $('[data-sidebar-menu]');
    if (!$menu.length) { return; }

    function openItem($li) {
        $li.addClass('open');
        $li.children('a').addClass('subdrop').attr('aria-expanded', 'true');
        $li.children('ul').stop(true, true).slideDown(220);
    }

    function closeItem($li) {
        $li.removeClass('open');
        $li.children('a').removeClass('subdrop').attr('aria-expanded', 'false');
        $li.children('ul').stop(true, true).slideUp(220);
    }

    $menu.on('click', 'li.submenu > a', function (event) {
        event.preventDefault();

        var $li = $(this).parent();
        var wasOpen = $li.hasClass('open');

        $li.siblings('li.submenu.open').each(function () { closeItem($(this)); });

        if (wasOpen) { closeItem($li); } else { openItem($li); }
    });

    // Mobile drawer: close after choosing a page.
    function closeDrawer() {
        $('.main-wrapper').removeClass('slide-nav');
        $('.sidebar-overlay').removeClass('opened');
        $('html').removeClass('menu-opened');
    }

    $menu.on('click', 'a[href]:not([href^="javascript"])', function () {
        if ($('.main-wrapper').hasClass('slide-nav')) { closeDrawer(); }
    });

    $(document).on('keydown', function (event) {
        if (event.key === 'Escape' && $('.main-wrapper').hasClass('slide-nav')) { closeDrawer(); }
    });

    // Keep the current page visible in a long menu.
    var active = $menu.find('a.active[aria-current="page"]').get(0);
    if (active && active.scrollIntoView) {
        setTimeout(function () { active.scrollIntoView({ block: 'nearest' }); }, 50);
    }
})(jQuery);
