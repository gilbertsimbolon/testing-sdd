/*
 * Template eskalasi (SDD T8): the text templates of a type are a list the admin can grow and shrink.
 */
(function () {
    'use strict';

    document.addEventListener('click', function (event) {
        var add = event.target.closest ? event.target.closest('[data-add-text-template]') : null;
        var remove = event.target.closest ? event.target.closest('[data-remove-text-template]') : null;

        if (add) {
            var box = add.closest('[data-text-templates]');
            var row = box.querySelector('template[data-text-template-row]');

            if (row) {
                box.querySelector('[data-text-template-list]').appendChild(row.content.cloneNode(true));
            }

            return;
        }

        if (remove) {
            var item = remove.closest('[data-text-template-item]');

            if (item) {
                item.remove();
            }
        }
    });
}());
