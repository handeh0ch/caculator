# Unit — дизайн-система

## Направление
Минималистичный финансовый инструмент: светлая нейтральная основа, белые карточки, тёмная типографика, зелёный для выручки/прибыльных результатов, красный для расходов/убытка, охра для безубыточности. Исходный прототип в чате использовал нейтральную тему и эти акценты; фиксируем светлую тему как рабочее решение. Без градиентов, фото, тяжёлых иллюстраций и внешних шрифтов.

`prototype.html` — визуальный референс и демонстрация UX; его JS/localStorage не являются архитектурой production SSR. На широком экране две колонки (параметры слева, результаты справа), на узком — один столбец. Страницы сценариев/сравнения сохраняют ту же шапку и компоненты.

## Токены
| Token | Value | Use |
|---|---|---|
| --bg | #f5f6f7 | фон страницы |
| --surface | #ffffff | карточки |
| --surface-alt | #f2f4f4 | вложенные поверхности |
| --text | #17231f | основной текст |
| --muted | #596861 | вторичный текст |
| --line | #dce3df | границы |
| --green | #087b60 | текст успеха и основной акцент |
| --green-fill | #159b78 | график выручки |
| --red | #b34437 | текст убытка |
| --red-fill | #e07869 | график расходов |
| --amber | #a66c08 | маркер безубыточности |
| --focus | #087b60 | фокус |

Typography: system-ui, -apple-system, Segoe UI, sans-serif. 12–14px labels, 15–16px body, 24–32px headings, 38–46px hero KPI; tabular numerals for money. 4/8px spacing rhythm, page max width 1160px, card padding 24px (16px mobile), card radius 16px, input radius 10px, subtle borders; no excessive shadows. Minimum 40–44px interactive targets.

## Layout
- Header: Unit logo (simple chart icon, wordmark), Calculator / Scenarios / Compare navigation, compact label «Модель на месяц» where useful.
- Calculator: title + one sentence; left panel price, cost, CAC, fixed costs, sales number, slider, primary calculate button; scenario name and save action. Right panel hero operating profit (before tax), four KPI cards, line chart and legend, break-even and margins. Place explanatory model limits immediately below.
- Scenarios: cards/list with name, date, revenue/profit and orders, actions Open/Edit/Delete; empty state with link to calculator.
- Compare: two scenario selectors, KPI table with A/B/Δ, simple profit/revenue/expenses comparison. Undefined metrics as em dash, difference omitted if either undefined.

## Behavior
The prototype recalculates on input for fast exploration and also exposes a calculate button. The final PHP app should use standard GET form submission as the required path (no client calculation necessary); retain slider sync as enhancement. The prototype browser-local scenarios are illustrative; real app persists to PostgreSQL. Keep navigation and action feedback obvious. Numeric fields should accept Russian decimal comma or dot; use text+inputmode decimal where appropriate. Render negative values with minus sign, not color alone. Chart axes must be legible at mobile width; the main KPI and table convey values even if the chart is unavailable. Use correct labels (profit before tax, contribution per order, not net profit).

## Accessibility
Visible form labels, explicit focus outline, keyboard navigation, input error text and associated labels, no color-only status, meaningful chart accessible description. Avoid animating during input except subtle transitions; honor reduced motion. Provide comparison table horizontal scroll on narrow screens if needed.
