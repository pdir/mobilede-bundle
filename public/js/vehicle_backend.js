/**
 * Moves the vehicle info box (rendered with the toolbar in the global operations)
 * to the end of the vehicle list, below the pagination.
 *
 * The back end uses Turbo: filters, sorting and the pagination only reload the
 * "contao-main" frame, so the box is moved again after every frame update.
 */
(function () {
    'use strict';

    function moveVehicleInfo() {
        var info = document.getElementById('pdirVehicleInfo');

        if (!info) {
            return;
        }

        var listing = document.getElementById('tl_listing') || document.querySelector('.tl_empty');

        if (!listing) {
            return;
        }

        // In select mode the list is wrapped in a form; the info box contains forms itself
        var anchor = listing.closest('#tl_select') || listing;
        var container = anchor.parentElement;

        if (!container || info.parentElement === container) {
            return;
        }

        container.appendChild(info);
    }

    document.addEventListener('DOMContentLoaded', moveVehicleInfo);
    document.addEventListener('turbo:load', moveVehicleInfo);
    document.addEventListener('turbo:frame-load', moveVehicleInfo);
    document.addEventListener('turbo:render', moveVehicleInfo);

    if ('loading' !== document.readyState) {
        moveVehicleInfo();
    }
})();
