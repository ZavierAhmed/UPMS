from pathlib import Path
from decimal import Decimal
import json
import zipfile
import xml.etree.ElementTree as ET

root = Path('docs/uat4a-financial-acceptance/evidence/browser')
ns = {'s': 'http://schemas.openxmlformats.org/spreadsheetml/2006/main'}
results = []
for path in sorted(root.glob('*.xlsx')):
    with zipfile.ZipFile(path) as archive:
        rows = ET.fromstring(archive.read('xl/worksheets/sheet1.xml')).findall('s:sheetData/s:row', ns)
        cells = [row.findall('s:c', ns) for row in rows]
        def value(cell):
            return cell.findtext('s:v', default='', namespaces=ns) if cell.get('t') != 'inlineStr' else cell.findtext('s:is/s:t', default='', namespaces=ns)
        header = next(i for i, row in enumerate(cells) if [value(c) for c in row][0] == 'Date')
        columns = [value(c) for c in cells[header]]
        financial = [row for row in cells[header + 1:] if row and row[0].get('s') == '2']
        assert financial, path.name
        assert 'wrapText="1"' in archive.read('xl/styles.xml').decode()
        assert 'formatCode="yyyy-mm-dd"' in archive.read('xl/styles.xml').decode()
        for row in financial:
            for index, column in enumerate(columns):
                if any(word in column.lower() for word in ['debit', 'credit', 'balance', 'outstanding']):
                    if value(row[index]):
                        assert row[index].get('t') is None, (path.name, column)
                        Decimal(value(row[index]))
        if path.name == 'customer-ledger.xlsx':
            assert len(financial) == 10
            multiple = [row for row in financial if value(row[1]) == '1 LTR MG (02)\n700 ML SHELL (02)']
            assert len(multiple) == 1
            assert value(multiple[0][2]) == '02'
            assert value(multiple[0][3]) == '109500.00'
            assert sum(Decimal(value(row[3])) for row in financial) == Decimal('159315.00')
            assert sum(Decimal(value(row[4])) for row in financial) == Decimal('39000.00')
            assert value(financial[-1][5]) == '120315.00'
        results.append({'file': path.name, 'passed': True, 'financialRows': len(financial), 'numericMoney': True, 'numericFormattedDates': True, 'wrapping': True})
(root / 'excel-checks.json').write_text(json.dumps({'passed': True, 'results': results}, indent=2), encoding='utf-8')
print(f'{len(results)} actual Excel exports passed numeric/date/wrapping checks')
