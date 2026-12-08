import json, re, os
os.chdir(os.path.dirname(os.path.abspath(__file__)))
SP = '/tmp/claude-0/-home-claude/a6ca971b-ac50-5087-abb7-98999e1ac54a/scratchpad/svc7/'
EXP = json.load(open(SP + 'export.json'))
B = 'https://staging.dragonslots-gr.gr'
LANGS = ['en', 'uk', 'de', 'es', 'fr', 'pt', 'tr', 'zh']
PIDS = ['4981', '4982', '4983', '4984', '4985', '4986']


def tlen(t):
    return len(t.replace('%currentyear%', '2026'))


pages = {}
for pid in PIDS:
    langs = {}
    for lang in LANGS:
        d = json.load(open(f'{pid}-{lang}.json'))
        langs[lang] = {'title': d['title'], 'slug': d['slug'], 'fields': d['fields']}
    pages[pid] = {'source_id': int(pid), 'source_slug': EXP[pid]['slug'], 'type': EXP[pid]['type'],
                  'thumb_name': langs['en']['slug'], 'thumb_alt': langs['en']['title'], 'langs': langs}

# ---- RU fixes ----
link_map = {
    '/services/corporate-changes/articles-amendment/': 4981,
    '/services/corporate-changes/company-name-change/': 4982,
    '/services/corporate-changes/ubo-update/': 4983,
    '/services/corporate-changes/board-member-change/': 4844,
    '/services/corporate-changes/share-transfer/': 4845,
    '/services/corporate-changes/share-capital-increase/': 4846,
    '/services/corporate-changes/share-capital-decrease/': 4847,
    '/services/trademarks/': 4749,
    '/target/ukrainian-entrepreneurs/': 4757,
    '/licensing/creditor-licence/': 4984,
    '/licensing/fund-manager/': 4985,
    '/accounting/interim-reports/': 4699,
    '/industry/startups/': 4529,
}
NB = r'[\s\x{00A0}]+'
ru_titles = {
    '4981': 'Изменение устава OÜ в Эстонии: решение и регистрация %currentyear%',
    '4982': 'Смена названия эстонской компании (OÜ) в Äriregister %currentyear%',
    '4983': 'Обновление данных о бенефициарах (UBO) в Эстонии %currentyear%',
    '4984': 'Лицензия кредитора и кредитного посредника в Эстонии %currentyear%',
    '4985': 'Лицензия управляющего фондом в Эстонии: AIFM и MiFID %currentyear%',
    '4986': 'Игорная лицензия в Эстонии: онлайн-казино и ставки %currentyear%',
    '4988': 'Комплаенс-календарь 2026-2027 для эстонской OÜ: все сроки',
}
exact_fix, regex_fix = {}, {}
for pid, t in ru_titles.items():
    kw = EXP[pid]['fields']['rank_math_focus_keyword']
    assert tlen(t) <= 60, (pid, tlen(t))
    assert kw.lower() in t.lower(), (pid, kw)
    exact_fix.setdefault(pid, []).append(['rank_math_title', EXP[pid]['fields']['rank_math_title'], t])
# fund manager: list item without <li>
regex_fix['4985'] = [['content_blocks_6_tariff_items_1_package_items', r'\n(?!<li>)(AML-процедуры и проверка инвесторов)', '\n<li>\\1']]
# gambling tax: 5,5% in 2026; bill 1106 SE (Riigikogu, Nov 2026) would keep 5,5% from 1.07.2027
regex_fix['4986'] = [
    ['rank_math_description', r'Налог 5% на GGR', 'Налог 5,5% на GGR'],
    ['content_blocks_3_content', r'(4,0% с 2029 года)(?! \(действующий закон\))', '\\1 (действующий закон)'],
    ['content_blocks_11_content', r'(старые обзоры с цифрой 7%' + NB + r'устарели\.)(?! В ноябре 2026)',
     '\\1 В ноябре 2026 года в Рийгикогу внесён законопроект 1106 SE: если его примут, ставка вернётся к 5,5% с 1 июля 2027 года, а снижение в 2028–2029 годах отменят.'],
    ['content_blocks_12_faq_items_3_answer', r'^(5,5%' + NB + r'от валового игрового дохода в 2026 году), с ежегодным снижением до 4% с 2029 года\.',
     '\\1. По действующему закону ставка ежегодно снижается до 4% с 2029 года, но законопроект 1106 SE предлагает сохранить 5,5%.'],
]
d86 = EXP['4986']['fields']['rank_math_description'].replace('Налог 5% на GGR', 'Налог 5,5% на GGR')
assert len(d86) <= 160, len(d86)
for pid in PIDS:
    pages[pid]['ru'] = {'regex': regex_fix.get(pid, []), 'exact': exact_fix.get(pid, [])}

# ---- blog post 4988 ----
meta = json.load(open('b4988/meta.json'))
plangs = {}
for lang in LANGS:
    m = meta[lang]
    plangs[lang] = {'title': m['title'], 'slug': m['slug'], 'excerpt': m['excerpt'], 'rm': m['rm'],
                    'content': open(f'b4988/{lang}.html', encoding='utf-8').read().strip()}
posts = {'4988': {'source_id': 4988, 'source_slug': EXP['4988']['slug'], 'thumb_name': meta['en']['slug'],
                  'thumb_alt': 'Compliance calendar 2026–2027 for an Estonian company: tax and filing deadlines',
                  'ru': {'exact': exact_fix['4988']}, 'langs': plangs}}
# blog links without a translation in the target language -> closest service/article (any language id)
post_fallback = {
    'dividendy-ili-zarplata': 844, 'kak-chitat-balans-i-otchyot-o-pribyli-estonskoj-ou': 2344,
    'vat-registratsiya-estoniya-kogda-nuzhna': 2156, 'novye-pravila-tsd-2026': 4843,
    'trudovoj-dogovor-v-estonii': 4843, 'godovoy-otchet-estoniya': 1372,
    'viza-i-vnzh-dlya-osnovatelya-estonskoj-kompanii': 2342, 'chto-takoe-e-residency-estonii': 2155,
    'oss-i-ioss-v-estonii': 2346, 'nalogi-dlya-kompaniy-v-estonii': 844, 'korporativnyj-nalog-estoniya-2026': 844,
    'kak-vesti-buhgalteriyu-o-samostoyatelno': 2344, 'kak-vybrat-buhgaltera-v-estonii': 2344,
    'korporativnye-uslugi-estoniya': 2341, 'kak-otkryt-kompaniyu-v-estonii-nerezedentu': 2149,
    'kak-otkryt-bankovskij-schyot-dlya-estonskoj-kompanii': 1620,
    'yuridicheskij-adres-vs-realnyj-ofis-v-estonii': 1377,
}

# ---- old «Company Changes» pages: link «Изменение устава…» / «Обновление данных UBO…» ----
ART = {'ru': 'Изменение устава', 'en': 'Amendment of the articles', 'uk': 'Зміна статуту', 'de': 'Satzungsänderung',
       'es': 'Modificación de estatutos', 'fr': 'Modification des statuts', 'pt': 'Alteração dos estatutos',
       'tr': 'Esas sözleşme değişikliği', 'zh': '修改章程'}
UBO = {'ru': 'Обновление данных UBO', 'en': 'UBO data update', 'uk': 'Оновлення даних UBO', 'de': 'Aktualisierung der UBO-Daten',
       'es': 'Actualización de datos UBO', 'fr': 'Mise à jour des données UBO', 'pt': 'Atualização dos dados UBO',
       'tr': 'UBO verilerinin güncellenmesi', 'zh': '更新UBO信息'}
relink = {ru: [{'field': 'content_blocks_9_text_right', 'labels': ART, 'target': 4981},
               {'field': 'content_blocks_9_text_right', 'labels': UBO, 'target': 4983}] for ru in ['4844', '4845', '4846', '4847']}

# ---- menu ----
L = {
 'Articles Amendment': {'ru': 'Изменение устава', 'uk': 'Зміна статуту', 'de': 'Satzungsänderung', 'es': 'Modificación de estatutos', 'fr': 'Modification des statuts', 'pt': 'Alteração dos estatutos', 'tr': 'Esas sözleşme değişikliği', 'zh': '章程修改'},
 'Company Name Change': {'ru': 'Смена названия', 'uk': 'Зміна назви', 'de': 'Namensänderung', 'es': 'Cambio de nombre', 'fr': 'Changement de dénomination', 'pt': 'Alteração do nome', 'tr': 'Unvan değişikliği', 'zh': '公司更名'},
 'UBO Update': {'ru': 'Актуализация UBO', 'uk': 'Оновлення UBO', 'de': 'UBO-Aktualisierung', 'es': 'Actualización UBO', 'fr': 'Mise à jour UBO', 'pt': 'Atualização UBO', 'tr': 'UBO güncelleme', 'zh': 'UBO信息更新'},
 'Investment Licences': {'ru': 'Инвестиционные лицензии', 'uk': 'Інвестиційні ліцензії', 'de': 'Investmentlizenzen', 'es': 'Licencias de inversión', 'fr': "Licences d'investissement", 'pt': 'Licenças de investimento', 'tr': 'Yatırım lisansları', 'zh': '投资牌照'},
 'Gambling Licence': {'ru': 'Игорная лицензия', 'uk': 'Ліцензія на гемблінг', 'de': 'Glücksspiellizenz', 'es': 'Licencia de juego', 'fr': 'Licence de jeux', 'pt': 'Licença de jogo', 'tr': 'Kumar lisansı', 'zh': '博彩牌照'},
 'Creditor Licences': {'ru': 'Кредиторные лицензии', 'uk': 'Ліцензії кредитора', 'de': 'Kreditgeberlizenzen', 'es': 'Licencias de crédito', 'fr': 'Licences de crédit', 'pt': 'Licenças de crédito', 'tr': 'Kredi lisansları', 'zh': '贷款牌照'},
}
labels = {}
for en, m in L.items():
    for lang, t in m.items(): labels.setdefault(lang, {})[en] = t
menu = {'items': [
  {'page': '4981', 'label': 'Articles Amendment', 'parent': {'title': 'Company Changes'}, 'after': {'ru': 4847}},
  {'page': '4982', 'label': 'Company Name Change', 'parent': {'title': 'Company Changes'}, 'after': {'page': '4981'}},
  {'page': '4983', 'label': 'UBO Update', 'parent': {'title': 'Company Changes'}, 'after': {'page': '4982'}},
  {'page': '4985', 'label': 'Investment Licences', 'parent': {'title': 'Licenses', 'top': 1}, 'after': {'obj': 2665}},
  {'page': '4986', 'label': 'Gambling Licence', 'parent': {'title': 'Licenses', 'top': 1}, 'after': {'page': '4985'}},
  {'page': '4984', 'label': 'Creditor Licences', 'parent': {'title': 'Licenses', 'top': 1}, 'after': {'page': '4986'}},
], 'labels': labels}

out = {'pages': pages, 'posts': posts, 'post_fallback': post_fallback, 'relink': relink, 'link_map': link_map,
       'menu': menu, 'alt': {'1037': 844, '844': 1037}}
blob = json.dumps(out, ensure_ascii=False)
assert B not in blob and 'staging' not in blob
json.dump(out, open('../../../wp-content/mu-plugins/lai-data/migrate-20261208.json', 'w'), ensure_ascii=False)
print('size', len(blob), 'L refs:', len(re.findall(r'\{L:\d+\}', blob)))

p = '../../../wp-content/mu-plugins/lai-data/lai-menu-strings.json'
txt = open(p, encoding='utf-8').read()
cur = json.loads(txt)
add = []
for en, m in L.items():
    if en in cur: continue
    row = {k: m[k] for k in ['de', 'es', 'fr', 'pt', 'tr', 'uk', 'zh']}; row['ru'] = m['ru']
    add.append('  ' + json.dumps(en, ensure_ascii=False) + ': ' + json.dumps(row, ensure_ascii=False))
if add:
    txt = txt.rstrip().rstrip('}').rstrip() + ',\n' + ',\n'.join(add) + '\n}\n'
    json.loads(txt)
    open(p, 'w', encoding='utf-8').write(txt)
print('menu strings added', len(add))
