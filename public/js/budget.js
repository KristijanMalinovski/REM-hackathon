document.querySelectorAll('[data-budget]').forEach(chart => {
  const buttons = [...chart.querySelectorAll('.budget-point')];
  const breakdowns = chart.querySelectorAll('[data-breakdown]');
  const totals = chart.querySelectorAll('[data-readout]');

  function selectMonth(index) {
    buttons.forEach((button, i) => {
      button.setAttribute('aria-pressed', String(index === i));
      breakdowns[i].hidden = totals[i].hidden = index !== i;
    });
  }

  buttons.forEach((button, index) => {
    button.addEventListener('click', () => selectMonth(index));
    button.addEventListener('keydown', event => {
      if (!['ArrowLeft', 'ArrowRight'].includes(event.key)) return;
      event.preventDefault();
      const next = index + (event.key === 'ArrowLeft' ? -1 : 1);
      if (buttons[next]) {
        buttons[next].focus();
        selectMonth(next);
      }
    });
  });
});
