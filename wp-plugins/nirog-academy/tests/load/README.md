# Load tests

Run these against a **staging copy** of the site, never the live site: they
create 2,000 test participants and send real traffic.

1. Load the demo programme (Course Studio → Load demo programme).
2. Create the participants: `wp eval-file tests/load/make-test-users.php`
   (users `load1` … `load2000`, password `Load-pass-1`, enrolled in the demo).
3. `cd tests/load && npm install undici@6.21.0`
4. Cost of each request, one at a time: `BASE=https://staging.example.com node cost.mjs`
5. Many participants at once:
   `BASE=https://staging.example.com USERS=2000 RAMP=420 HOLD=150 node run.mjs`
   - `RAMP`: seconds over which everyone logs in; `HOLD`: seconds everyone stays online.
   - Each participant logs in, opens Today and a lesson, reports watch progress
     every 30 s and opens another page about every 2 minutes.
6. Between runs: `wp eval-file tests/load/reset-test-users.php` (clears their devices,
   so the one-device rule does not send them to the device screen).
7. Afterwards delete the test users (`wp user delete $(wp user list --search='load*' --field=ID) --yes`)
   and remove the demo programme.

The load generator itself needs CPU: run it from a different machine than the server
for numbers that reflect the server alone.
