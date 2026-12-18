/*
 * Vanilla JS Phoca Tabs
 * https://www.phoca.cz
 *
 * Copyright (C) 2020 Jan Pavelka www.phoca.cz
 *
 * Licensed under the MIT license
 */

document.addEventListener('DOMContentLoaded', function () {
    document.querySelectorAll('.phTabsContainer').forEach(function (container) {
        container.style.display = container.classList.contains('active') ? '' : 'none';
    });

    document.querySelectorAll('.phTabs ul li a').forEach(function (link) {
        link.addEventListener('click', function (event) {
            event.preventDefault();

            const parent = this.closest('.phTabs');
            const id = this.id;

            if (!parent || !id) {
                return;
            }

            parent.querySelectorAll('ul li a').forEach(function (tabLink) {
                tabLink.classList.remove('active');
            });
            this.classList.add('active');

            parent.querySelectorAll('.phTabsContainer').forEach(function (container) {
                container.style.display = 'none';
                container.classList.remove('active');
            });

            const target = document.getElementById(id + 'Container');
            if (target) {
                target.style.display = '';
                target.classList.add('active');
            }
        });
    });
});