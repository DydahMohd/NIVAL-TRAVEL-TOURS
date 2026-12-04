'use strict';

const searchInput = document.querySelector('#admin-search');
const statusFilter = document.querySelector('#admin-status-filter');
const clearFiltersButton = document.querySelector('#admin-filter-reset');
const resultsCount = document.querySelector('#admin-results-count');
const noResultsRow = document.querySelector('#admin-no-results');
const inquiryRows = Array.from(document.querySelectorAll('[data-inquiry-row]'));

function filterInquiries() {
  const searchTerm = searchInput.value.trim().toLowerCase();
  const selectedStatus = statusFilter.value;
  let visibleCount = 0;

  inquiryRows.forEach((row) => {
    const matchesSearch = row.dataset.search.toLowerCase().includes(searchTerm);
    const matchesStatus = selectedStatus === '' || row.dataset.status === selectedStatus;
    const isVisible = matchesSearch && matchesStatus;

    row.hidden = !isVisible;
    if (isVisible) {
      visibleCount += 1;
    }
  });

  noResultsRow.hidden = visibleCount > 0;
  resultsCount.textContent = `Showing ${visibleCount} of ${inquiryRows.length} enquiries loaded (up to the latest 200).`;
}

if (searchInput && statusFilter && clearFiltersButton && resultsCount && noResultsRow) {
  searchInput.addEventListener('input', filterInquiries);
  statusFilter.addEventListener('change', filterInquiries);
  clearFiltersButton.addEventListener('click', () => {
    searchInput.value = '';
    statusFilter.value = '';
    filterInquiries();
    searchInput.focus();
  });

  filterInquiries();
}
