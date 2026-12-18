// Password toggle  | data-pw-toggle -> for input, data-pw-toggle-btn -> for toggle button
$(document).on('click', '[data-pw-toggle-btn]', function () {
    const $input = $(this).siblings('[data-pw-toggle]');
    $input.attr('type', $input.attr('type') === 'password' ? 'text' : 'password');
    $(this).children('i').toggleClass('bi-eye bi-eye-slash');
});

const imagePlaceholder = document.currentScript.dataset.imagePlaceholder;
const fallbackAppliedImages = new WeakSet();

window.setImageFallback = function (image) {
    let picture = image instanceof HTMLPictureElement ? image : image.closest?.('picture');
    const target = picture ? picture.querySelector('img') : image;

    if (!(target instanceof HTMLImageElement) || fallbackAppliedImages.has(target)) {
        return;
    }

    fallbackAppliedImages.add(target);
    const alreadyFallback = target.dataset.fallbackApplied === 'true';
    const failedUrls = [];
    const src = target.getAttribute('src');
    const srcset = target.getAttribute('srcset');

    if (target.dataset.failedSrc) {
        failedUrls.push(target.dataset.failedSrc);
    } else if (src && !alreadyFallback) {
        failedUrls.push(src);
    }
    if (target.dataset.failedSrcset) {
        failedUrls.push(target.dataset.failedSrcset);
    } else if (srcset) {
        failedUrls.push(srcset);
    }

    const sourceElements = picture?.querySelectorAll('source') || [];
    sourceElements.forEach(function (source) {
        const sourceSrcset = source.getAttribute('srcset');
        if (sourceSrcset) {
            failedUrls.push(sourceSrcset);
            source.setAttribute('media', 'none');
        }
    });

    if (failedUrls.length) {
        console.warn('Image failed to load; original URL(s):', failedUrls);
    }

    if (!picture) {
        picture = document.createElement('picture');
        target.parentNode.insertBefore(picture, target);
        picture.appendChild(target);
    }

    failedUrls.forEach(function (url) {
        const duplicate = Array.from(picture.querySelectorAll('source')).some(function (source) {
            return source.getAttribute('srcset') === url;
        });
        if (!duplicate) {
            const source = document.createElement('source');
            source.setAttribute('srcset', url);
            source.setAttribute('media', 'none');
            picture.insertBefore(source, target);
        }
    });

    target.removeAttribute('data-failed-src');
    target.removeAttribute('data-failed-srcset');
    target.removeAttribute('data-fallback-applied');
    target.removeAttribute('srcset');
    if (!alreadyFallback) {
        target.src = imagePlaceholder;
    }
};

document.addEventListener('error', function (event) {
    if (event.target instanceof HTMLImageElement) {
        window.setImageFallback(event.target);
    }
}, true);

document.querySelectorAll('img').forEach(function (image) {
    const source = image.getAttribute('src');

    if (image.dataset.fallbackApplied === 'true' || !source || !source.trim() || (image.complete && image.naturalWidth === 0)) {
        window.setImageFallback(image);
    }
});

$(function () {
    $('[data-select-all]').each(function () {
        const $master = $(this);
        const rowSelector = 'tbody ' + $master.data('select-all');
        const $scope = $master.closest('table');
        const $bulkBar = $('#bulkBar');

        function updateState() {
            const $rows = $scope.find(rowSelector);
            const checkedCount = $rows.filter(':checked').length;

            $master.prop('checked', $rows.length > 0 && checkedCount === $rows.length);
            $master.prop('indeterminate', checkedCount > 0 && checkedCount < $rows.length);

            $bulkBar.find('.bulk-count').text(`${checkedCount} selected`);
            $bulkBar.toggleClass('d-none', checkedCount === 0);
        }

        $master.on('change', function () {
            $scope.find(rowSelector).prop('checked', $master.is(':checked'));
            updateState();
        });

        $scope.on('change', rowSelector, updateState);

        $bulkBar.on('click', '#bulkClear', function () {
            $scope.find(rowSelector).prop('checked', false);
            $master.prop('checked', false).prop('indeterminate', false);
            updateState();
        });

        updateState();
    });
});
