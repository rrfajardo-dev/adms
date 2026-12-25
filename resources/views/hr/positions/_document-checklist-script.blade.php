<script>
    $(function () {
        var $checklist = $('#document-checklist');
        if (! $checklist.length) {
            return;
        }

        $('#select-all-documents').on('click', function () {
            $checklist.find('input[type="checkbox"]').prop('checked', true);
        });

        $('#unselect-all-documents').on('click', function () {
            $checklist.find('input[type="checkbox"]').prop('checked', false);
        });

        $checklist.on('change', '.js-document-include', function () {
            if (! this.checked) {
                $(this).closest('tr').find('.js-document-required').prop('checked', false);
            }
        });

        $checklist.on('change', '.js-document-required', function () {
            if (this.checked) {
                $(this).closest('tr').find('.js-document-include').prop('checked', true);
            }
        });
    });
</script>
