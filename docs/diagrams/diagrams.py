import os
import matplotlib
matplotlib.use('Agg')
import matplotlib.pyplot as plt
from matplotlib.patches import FancyBboxPatch, Ellipse, FancyArrowPatch, Rectangle, Polygon
from matplotlib import font_manager as fm

REG = fm.FontProperties(fname=r'C:\Windows\Fonts\times.ttf')
BOLD = fm.FontProperties(fname=r'C:\Windows\Fonts\timesbd.ttf')
LINE = '#46525a'
HEAD = '#eef1f0'
F = 21          # основной кегль на схеме; при ширине 16,3 см даёт около 8 пт
OUT = os.path.dirname(os.path.abspath(__file__)) + '/'
os.makedirs(OUT, exist_ok=True)


def canvas(w, h):
    fig = plt.figure(figsize=(w / 100, h / 100), dpi=100)
    ax = fig.add_axes([0, 0, 1, 1])
    ax.set_xlim(0, w)
    ax.set_ylim(0, h)
    ax.axis('off')
    return fig, ax


def txt(ax, x, y, s, bold=False, size=F, **kw):
    kw.setdefault('ha', 'center')
    kw.setdefault('va', 'center')
    ax.text(x, y, s, fontproperties=BOLD if bold else REG, fontsize=size, linespacing=1.15, **kw)


def box(ax, x, y, w, h, title, lines, head=56, step=36):
    ax.add_patch(FancyBboxPatch((x, y), w, h, boxstyle='round,pad=0,rounding_size=10', fc='white', ec=LINE, lw=1.8))
    ax.add_patch(FancyBboxPatch((x, y + h - head), w, head, boxstyle='round,pad=0,rounding_size=10', fc=HEAD, ec=LINE, lw=1.8))
    ax.add_patch(Rectangle((x + 1.5, y + h - head - 1), w - 3, 14, fc=HEAD, ec='none'))
    ax.plot([x, x + w], [y + h - head, y + h - head], color=LINE, lw=1.8)
    txt(ax, x + w / 2, y + h - head / 2, title, bold=True, size=F + 2)
    for i, line in enumerate(lines):
        txt(ax, x + 16, y + h - head - 30 - i * step, line, ha='left')


def arrow(ax, p1, p2, style='-|>', dashed=False, label=None, lpos=0.5, loff=(0, 16)):
    ax.add_patch(FancyArrowPatch(p1, p2, arrowstyle=style, mutation_scale=22, color=LINE, lw=1.8,
                                 linestyle=(0, (6, 4)) if dashed else '-', shrinkA=0, shrinkB=0))
    if label:
        txt(ax, p1[0] + (p2[0] - p1[0]) * lpos + loff[0], p1[1] + (p2[1] - p1[1]) * lpos + loff[1], label,
            size=F - 2, bbox=dict(fc='white', ec='none', pad=1))


def line(ax, xs, ys, dashed=False):
    ax.plot(xs, ys, color=LINE, lw=1.8, linestyle=(0, (6, 4)) if dashed else '-')


# --- варианты использования --------------------------------------------------
def actor(ax, x, y, name):
    ax.add_patch(Ellipse((x, y + 78), 34, 34, fc='white', ec=LINE, lw=2))
    line(ax, [x, x], [y + 61, y + 10])
    line(ax, [x - 30, x + 30], [y + 45, y + 45])
    line(ax, [x, x - 24], [y + 10, y - 26])
    line(ax, [x, x + 24], [y + 10, y - 26])
    txt(ax, x, y - 62, name, bold=True)


def uc(ax, x, y, s, w=400, h=84):
    ax.add_patch(Ellipse((x, y), w, h, fc='white', ec=LINE, lw=1.8))
    txt(ax, x, y, s)
    return x, y, w, h


def use_cases():
    fig, ax = canvas(1650, 1180)
    ax.add_patch(FancyBboxPatch((300, 15), 1050, 1150, boxstyle='round,pad=0,rounding_size=12', fc='none', ec=LINE, lw=1.8))
    txt(ax, 825, 1135, 'Веб-сервис анализа цен', bold=True, size=F + 3)
    b = [uc(ax, 545, 1040, 'Найти модификацию\nв каталоге'),
         uc(ax, 545, 935, 'Просмотреть предложения\nна выбранную дату'),
         uc(ax, 545, 830, 'Просмотреть историю\nи календарь цен'),
         uc(ax, 545, 710, 'Получить срез цен\nв формате JSON')]
    date = uc(ax, 1110, 935, 'Выбрать дату среза', w=380, h=70)
    o = [uc(ax, 1105, 560, 'Загрузить прайс-лист\nиз CSV'),
         uc(ax, 1105, 445, 'Обновить цены\nс сайтов магазинов')]
    a = [uc(ax, 1105, 300, 'Зарегистрировать\nкарточки магазинов'),
         uc(ax, 1105, 185, 'Создать учётную\nзапись'),
         uc(ax, 1105, 70, 'Просмотреть журнал\nдействий')]
    chk = uc(ax, 545, 500, 'Проверить артикул,\nдату, цену и наличие')
    login = uc(ax, 545, 250, 'Войти по логину\nи паролю')
    actor(ax, 140, 900, 'Закупщик\nстудии')
    actor(ax, 140, 610, 'Внешняя\nпрограмма')
    actor(ax, 1510, 470, 'Оператор\nданных')
    actor(ax, 1510, 150, 'Администратор')
    for u in b[:3]:
        line(ax, [172, u[0] - u[2] / 2], [945, u[1]])
    line(ax, [172, b[3][0] - b[3][2] / 2], [655, b[3][1]])
    for u in o:
        line(ax, [1478, u[0] + u[2] / 2], [515, u[1]])
    for u in a:
        line(ax, [1478, u[0] + u[2] / 2], [195, u[1]])
    # Обобщение: администратор наследует варианты использования оператора.
    ax.add_patch(FancyArrowPatch((1510, 262), (1510, 368), arrowstyle='-|>,head_width=8,head_length=14', mutation_scale=1,
                                 color=LINE, lw=1.8, fc='white'))
    arrow(ax, (745, 935), (920, 935), style='->', dashed=True, label='«include»')
    arrow(ax, (700, 737), (1020, 904), style='->', dashed=True, label='«include»', lpos=0.55, loff=(40, -10))
    arrow(ax, (905, 560), (700, 527), style='->', dashed=True, label='«include»', lpos=0.5, loff=(5, 24))
    arrow(ax, (905, 445), (700, 473), style='->', dashed=True, label='«include»', lpos=0.5, loff=(5, -24))
    arrow(ax, (905, 300), (745, 262), style='->', dashed=True, label='«include»', lpos=0.5, loff=(0, 22))
    arrow(ax, (980, 412), (690, 280), style='->', dashed=True, label='«include»', lpos=0.3, loff=(-10, 14))
    fig.savefig(OUT + 'usecase.png', dpi=100)


# --- классы по ролям MVC -------------------------------------------------------
def classes():
    fig, ax = canvas(1650, 980)
    txt(ax, 190, 905, 'Контроллеры', bold=True, size=F + 3)
    txt(ax, 800, 922, 'Модель', bold=True, size=F + 3)
    txt(ax, 1445, 905, 'Представление', bold=True, size=F + 3)
    txt(ax, 1445, 495, 'Хранилище', bold=True, size=F + 3)
    box(ax, 15, 560, 350, 310, 'public/index.php', ['GET: catalog, product,', 'about, api, login, admin', 'POST: login, logout, admin', 'ответы 400, 403, 404', 'HTML или JSON'], step=34)
    box(ax, 15, 130, 350, 310, 'bin/console.php', ['init', 'import файл.csv', 'register файл.json', 'refresh', 'user логин роль пароль'], step=34)
    ax.add_patch(FancyBboxPatch((450, 105), 700, 780, boxstyle='round,pad=0,rounding_size=12', fc='none', ec=LINE, lw=1.5,
                                linestyle=(0, (6, 4))))
    box(ax, 470, 640, 660, 230, 'PriceCatalog', ['products(day, search)', 'offers(code, day), history(code, day)', 'snapshot(product, day)', 'statistics(offers)'], step=34)
    box(ax, 470, 465, 240, 150, 'PriceCalendar', ['forProduct()'])
    box(ax, 722, 465, 190, 150, 'Database', ['open()', 'write()'])
    box(ax, 924, 465, 206, 150, 'Access', ['can(role, right)', 'authenticate()'])
    box(ax, 470, 125, 320, 315, 'ImportPrices', ['validDay(day)', 'read(db, file)'])
    box(ax, 810, 125, 320, 315, 'RetailSources', ['register()', 'observation()', 'refresh()'])
    box(ax, 1250, 560, 390, 310, 'views/*.php', ['layout, catalog, product', 'price-calendar', 'login, admin', 'about, error', 'helpers.php'], step=34)
    box(ax, 1250, 125, 390, 340, 'SQLite', ['products, shops, offers', 'observations', 'offer_sources', 'archive_sources,', '  archive_prices', 'users, audit_log'], step=36)
    arrow(ax, (365, 715), (450, 715), label='вызов', loff=(0, 18))
    arrow(ax, (365, 285), (450, 285), label='вызов', loff=(0, 18))
    line(ax, [190, 190, 1445, 1445], [870, 950, 950, 925])
    ax.add_patch(FancyArrowPatch((1445, 930), (1445, 870), arrowstyle='-|>', mutation_scale=22, color=LINE, lw=1.8))
    txt(ax, 800, 950, 'данные для шаблона', size=F - 2, bbox=dict(fc='white', ec='none', pad=2))
    arrow(ax, (1150, 300), (1250, 300), label='SQL', loff=(0, 18))
    txt(ax, 800, 60, 'RetailSources читает карточки 4FRAG, XCOM-SHOP и KNS по HTTPS (cURL)', size=F - 1)
    fig.savefig(OUT + 'classes.png', dpi=100)


# --- деятельность ----------------------------------------------------------------
def activity():
    fig, ax = canvas(1650, 780)

    def step(x, y, s, w=280, h=88):
        ax.add_patch(FancyBboxPatch((x - w / 2, y - h / 2), w, h, boxstyle='round,pad=0,rounding_size=24', fc='white', ec=LINE, lw=1.8))
        txt(ax, x, y, s)

    def diamond(x, y, s, w=270, h=120):
        ax.add_patch(Polygon([(x, y + h / 2), (x + w / 2, y), (x, y - h / 2), (x - w / 2, y)], fc=HEAD, ec=LINE, lw=1.8))
        txt(ax, x, y, s, size=F - 1)

    ax.add_patch(Ellipse((40, 690), 34, 34, fc=LINE, ec=LINE))
    step(225, 690, 'Запуск\nimport файл.csv', w=270)
    step(570, 690, 'BEGIN\nIMMEDIATE', w=250)
    step(905, 690, 'Проверить\nзаголовок CSV', w=250)
    diamond(1270, 690, 'Есть ещё\nстрока?')
    step(1270, 490, 'Проверить формат,\nдату, цену, артикул', w=300)
    diamond(900, 490, 'Запись за этот\nдень уже есть?', w=300)
    step(530, 490, 'INSERT,\nдобавлено + 1', w=250)
    diamond(900, 290, 'Значения\nсовпадают?', w=270)
    step(530, 290, 'Повтор,\nповторы + 1', w=250)
    step(1270, 290, 'Ошибка с номером\nзаписи', w=280)
    step(1270, 90, 'ROLLBACK,\nфайл не применён', w=280)
    step(1530, 290, 'COMMIT,\nсчётчики', w=200)
    ax.add_patch(Ellipse((1530, 90), 44, 44, fc='white', ec=LINE, lw=2))
    ax.add_patch(Ellipse((1530, 90), 26, 26, fc=LINE, ec=LINE))

    arrow(ax, (57, 690), (90, 690))
    arrow(ax, (360, 690), (445, 690))
    arrow(ax, (695, 690), (780, 690))
    arrow(ax, (1030, 690), (1135, 690))
    arrow(ax, (1270, 630), (1270, 534), label='да', loff=(24, 0))
    arrow(ax, (1120, 490), (1050, 490))
    arrow(ax, (750, 490), (655, 490), label='нет', loff=(0, 18))
    arrow(ax, (900, 430), (900, 350), label='да', loff=(24, 0))
    arrow(ax, (765, 290), (655, 290), label='да', loff=(0, 18))
    arrow(ax, (1035, 290), (1130, 290), label='нет', loff=(0, 18))
    arrow(ax, (1270, 446), (1270, 334), dashed=True, label='ошибка', loff=(50, 0))
    arrow(ax, (1270, 246), (1270, 134))
    arrow(ax, (1410, 90), (1508, 90))
    line(ax, [1405, 1530], [690, 690])
    arrow(ax, (1530, 690), (1530, 334), label='нет', loff=(24, 0))
    arrow(ax, (1530, 246), (1530, 112))
    line(ax, [405, 365, 365], [490, 490, 590])
    line(ax, [405, 365, 365], [290, 290, 490])
    line(ax, [365, 1120, 1120], [590, 590, 660])
    arrow(ax, (1120, 660), (1190, 664))
    txt(ax, 740, 610, 'к следующей строке', size=F - 2)
    fig.savefig(OUT + 'activity.png', dpi=100)


use_cases()
classes()
activity()
