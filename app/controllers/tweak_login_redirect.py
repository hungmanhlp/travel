from pathlib import Path
p=Path('AdminController.php')
data=p.read_text(encoding='utf-8',errors='ignore')
data=data.replace("$target = in_array($role, ['admin', 'editor'], true) ? 'admin' : 'account';","$target = '';")
p.write_text(data,encoding='utf-8')
print('login redirect updated')
