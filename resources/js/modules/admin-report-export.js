// Only called from the admin dashboard's export button.
export async function createAdminWorkbook(payload) {
    const excel = await import('exceljs');
    const Workbook = excel.Workbook || excel.default.Workbook;
    const workbook = new Workbook();
    workbook.creator = 'toGift';
    workbook.created = new Date();

    for (const sheet of payload.sheets) {
        const ws = workbook.addWorksheet(sheet.name, {
            views: [{ state: 'frozen', ySplit: 3, rightToLeft: payload.rtl }],
        });
        const columns = sheet.headers.length;
        ws.addRow([sheet.title]);
        if (columns > 1) ws.mergeCells(1, 1, 1, columns);
        ws.getCell(1, 1).font = { bold: true, size: 14, color: { argb: 'FF861D3C' } };
        ws.addRow([sheet.scope]);
        if (columns > 1) ws.mergeCells(2, 1, 2, columns);
        ws.getCell(2, 1).alignment = { wrapText: true, vertical: 'middle' };
        ws.getCell(2, 1).font = { color: { argb: 'FF706870' } };
        ws.getRow(2).height = sheet.scope.length > 100 ? 60 : 36;
        const header = ws.addRow(sheet.headers);
        header.height = 23;
        header.eachCell(cell => {
            cell.font = { bold: true, color: { argb: 'FFFFFFFF' } };
            cell.fill = { type: 'pattern', pattern: 'solid', fgColor: { argb: 'FF861D3C' } };
            cell.alignment = { vertical: 'middle', wrapText: true };
        });

        // Numbers remain numeric; text is passed as a string, never as a formula.
        sheet.rows.forEach((values, index) => {
            const row = ws.addRow(values);
            row.eachCell(cell => {
                if (index % 2 === 1) cell.fill = { type: 'pattern', pattern: 'solid', fgColor: { argb: 'FFF7F1F3' } };
                if (typeof cell.value === 'number') cell.numFmt = '#,##0.###';
            });
        });
        for (let column = 1; column <= columns; column++) {
            const maxLength = sheet.rows.reduce(
                (max, row) => Math.max(max, String(row[column - 1] ?? '').length),
                String(sheet.headers[column - 1]).length,
            );
            ws.getColumn(column).width = Math.min(58, Math.max(15, maxLength + 4));
        }
        if (sheet.rows.length) ws.autoFilter = { from: { row: 3, column: 1 }, to: { row: 3 + sheet.rows.length, column: columns } };
        if (sheet.moneyRows) {
            for (const rowIndex of sheet.moneyRows) ws.getCell(rowIndex + 4, 2).numFmt = '#,##0.000 "JOD"';
        }
    }
    return workbook;
}

export async function downloadAdminWorkbook(payload) {
    const workbook = await createAdminWorkbook(payload);
    const buffer = await workbook.xlsx.writeBuffer();
    const blob = new Blob([buffer], { type: 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet' });
    const url = URL.createObjectURL(blob);
    const link = document.createElement('a');
    link.href = url;
    link.download = payload.filename + '.xlsx';
    document.body.append(link);
    link.click();
    link.remove();
    setTimeout(() => URL.revokeObjectURL(url), 1000);
}
