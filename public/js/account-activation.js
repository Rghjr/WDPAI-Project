(function () {
    const roleSelect = document.getElementById('activation-role');
    if (!roleSelect) {
        return;
    }

    const companyFields = document.getElementById('activation-company-fields');
    const companyMode = document.getElementById('activation-company-mode');
    const existingCompany = document.getElementById('activation-existing-company');
    const newCompany = document.getElementById('activation-new-company');
    const clientSelect = document.getElementById('activation-client-id');
    const newCompanyInputs = [
        'activation-company-name',
        'activation-company-address',
        'activation-company-city',
        'activation-company-latitude',
        'activation-company-longitude',
    ].map(function (id) {
        return document.getElementById(id);
    }).filter(Boolean);

    function toggleCompanyFields() {
        const isReporter = roleSelect.value === 'REPORTER';
        const isExisting = companyMode.value === 'existing';

        companyFields.hidden = !isReporter;
        existingCompany.hidden = !isReporter || !isExisting;
        newCompany.hidden = !isReporter || isExisting;
        clientSelect.required = isReporter && isExisting;
        newCompanyInputs.forEach(function (input) {
            input.required = isReporter && !isExisting;
        });
    }

    roleSelect.addEventListener('change', toggleCompanyFields);
    companyMode.addEventListener('change', toggleCompanyFields);
    toggleCompanyFields();
})();
