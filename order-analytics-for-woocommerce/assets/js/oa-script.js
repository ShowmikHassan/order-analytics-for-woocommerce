document.addEventListener('DOMContentLoaded', function () {

    // Handle Remark Checkbox
    const checkboxes = document.querySelectorAll('.remark-box');
    checkboxes.forEach(box => {
        box.addEventListener('click', function () {
            this.classList.toggle('checked');
        });
    });

    // Handle Download Button
    const btn = document.getElementById('download-btn');
    if (btn) {
        btn.addEventListener('click', downloadCSV);
    }
});

function downloadCSV() {
    const table = document.getElementById('summary-table');
    let csv = [];

    const rows = table.querySelectorAll('tr');

    let firstOrderId = '';
    let lastOrderId = '';

    for (let i = 0; i < rows.length; i++) {
        let row = [], cols = rows[i].querySelectorAll('td, th');

        let isBodyRow = i > 0;

        for (let j = 0; j < cols.length; j++) {
            let data = cols[j].innerText.replace(/(\r\n|\n|\r)/gm, '').trim();

            // Capture Order ID (second column)
            if (isBodyRow && j === 1) {
                if (!firstOrderId) firstOrderId = data;
                lastOrderId = data;
            }

            // Remark Column Status
            if (isBodyRow && cols[j].classList.contains('remark')) {
                const box = cols[j].querySelector('.remark-box');
                data = (box && box.classList.contains('checked')) ? 'Checked' : '';
            }

            data = data.replace(/"/g, '""');
            row.push('"' + data + '"');
        }
        csv.push(row.join(','));
    }

    const csvString = csv.join('\n');
    let filename = 'Order_Summary.csv';

    if (firstOrderId && lastOrderId) {
        filename = `Order Summary - ${firstOrderId} to ${lastOrderId}.csv`;
    } else if (firstOrderId) {
        filename = `Order Summary - ${firstOrderId}.csv`;
    }

    const blob = new Blob([csvString], { type: 'text/csv;charset=utf-8;' });

    const link = document.createElement("a");
    if (link.download !== undefined) {
        const url = URL.createObjectURL(blob);
        link.setAttribute("href", url);
        link.setAttribute("download", filename);
        link.style.visibility = 'hidden';
        document.body.appendChild(link);
        link.click();
        document.body.removeChild(link);
    }
}
