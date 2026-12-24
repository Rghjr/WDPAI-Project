(function () {
    const roleSelect = document.getElementById('requested_role');
    if (!roleSelect) {
        return;
    }

    const companyGroup = document.getElementById('company-name-group');
    const companyInput = document.getElementById('company_name');
    if (!companyGroup || !companyInput) {
        return;
    }

    function toggleCompanyField() {
        const isReporter = roleSelect.value === 'REPORTER';
        companyGroup.hidden = !isReporter;
        companyInput.disabled = !isReporter;
        companyInput.required = isReporter;
    }

    roleSelect.addEventListener('change', toggleCompanyField);
    toggleCompanyField();
})();
