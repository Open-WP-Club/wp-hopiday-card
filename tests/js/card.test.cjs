const assert = require('node:assert/strict');
const {test} = require('node:test');
const {schedule, arrival, siteToday, calendarLength} = require('../../assets/js/card.js');

const date = (key) => new Date(key + 'T00:00:00Z');
const iso = (value) => value?.toISOString().slice(0, 10);
const weekdays = [1, 2, 3, 4, 5];

test('dispatch resumes after holidays spanning two years', () => {
    const dispatch = schedule(weekdays, [], [
        '2026-12-28', '2026-12-29', '2026-12-30', '2026-12-31', '2027-01-01',
    ]);
    assert.equal(iso(dispatch.after(date('2026-12-28'), 1)), '2027-01-04');
});

test('delivery counts working days independently of dispatch', () => {
    const sent = date('2027-01-04');
    const delivery = schedule(weekdays, [], ['2027-01-05']);
    assert.equal(iso(arrival(sent, 0, delivery)), '2027-01-04');
    assert.equal(iso(arrival(sent, 1, delivery)), '2027-01-06');
    assert.equal(iso(arrival(sent, 2, delivery)), '2027-01-07');
    assert.equal(arrival(null, 1, delivery), null);
});

test('date exceptions work even without recurring working days', () => {
    const exceptional = schedule([], ['2027-01-02', '2027-01-09'], ['2027-01-02']);
    assert.equal(iso(exceptional.after(date('2027-01-01'), 1)), '2027-01-09');
    assert.equal(exceptional.after(date('2027-01-10'), 1), null);
});

test('closed exceptions override open exceptions and weekdays', () => {
    const dispatch = schedule(weekdays, ['2027-01-04', '2027-01-09'], ['2027-01-04']);
    assert.equal(dispatch.isWorking(date('2027-01-04')), false);
    assert.equal(dispatch.isWorking(date('2027-01-09')), true);
});

test('fixed site timezone controls the calendar date', (t) => {
    t.mock.method(Date, 'now', () => Date.parse('2026-12-31T23:30:00Z'));
    assert.equal(siteToday('+02:00'), '2027-01-01');
    assert.equal(siteToday('-02:00'), '2026-12-31');
});

test('calendar covers the holiday schedule and the return to dispatch', () => {
    const config = {
        end: '2027-01-03', closed: [], open: [],
        delivery_open: [], delivery_closed: ['2027-01-20'],
    };
    const dispatch = schedule(weekdays, [], ['2027-01-20', '2027-01-21', '2027-01-22']);
    assert.equal(calendarLength(date('2026-12-28'), config, dispatch), 35);
    assert.equal(calendarLength(date('2027-02-01'), config, dispatch), 14);
});
