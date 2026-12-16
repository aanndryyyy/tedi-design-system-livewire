`disabledMatchers` accepts a mix of matcher shapes. This story combines a `{ before }` matcher (all past dates), a `{ dayOfWeek }` matcher (Sun/Sat) and a predicate function (the 15th of any month).

<!-- Blade port: matcher objects and predicate functions have no server-side analogue. The `{ before }` matcher becomes the port-only `min-date` prop, which also disables the earlier months and years in the header dropdowns; the weekday and 15th rules become a flat `disabledDays` array of `Y-m-d` strings for the month on screen. -->
