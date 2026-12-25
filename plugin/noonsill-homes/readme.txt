=== Noonsill homes ===
Requires at least: 6.5
Requires PHP: 8.0
Stable tag: 1.0.0
License: GPLv2 or later

Homes with floor plans that show where the sun falls, a search by room and hour, and viewing requests.

== Short form for doors and furniture ==

Rooms are numbered from 0, in the order of the table. Walls are N (top), E (right), S (bottom) and W (left). All numbers are meters.

Doors: [x, y, width, type, side]
Type "h" is a door in a horizontal wall and "v" in a vertical one. "o" and "ov" are openings without a door. Side is 1 or -1, the way it swings.

Front door: [room, wall, distance]

Furniture against a wall:
["bed", room, wall, distance, bed width]
["sofa", room, wall, distance, length]
["counter", room, wall, distance, length]
["desk", room, wall, distance, length]
["tub", room, wall, distance]
["wc", room, wall, distance]

Furniture in the room, measured from its top left corner to the middle of the piece:
["table", room, x, y, chairs]
["rtable", room, x, y, length]
["low", room, x, y]
["chair", room, x, y]

== How the sun is worked out ==

The sun's height and direction come from the latitude, longitude and timezone in the settings, for the 15th of the month. Windows are taken to start 0.5 m above the floor and end at 2.2 m. Trees, curtains and other buildings are not counted.
