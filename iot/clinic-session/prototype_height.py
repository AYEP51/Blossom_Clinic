"""Stable object-height samples for the labelled prototype demonstration only."""
from collections import deque
from statistics import median


from surface import EmptySurface


class PrototypeHeightGate:
    def __init__(self):
        self.appointment_id = None
        self.surface = EmptySurface(8)
        self.live_object_height_cm = None
        self.samples = deque(maxlen=5)

    @property
    def baseline_distance_cm(self):
        return self.surface.distance

    def select(self, appointment_id):
        if self.appointment_id != appointment_id:
            self.appointment_id = appointment_id
            self.surface = EmptySurface(8)
            self.live_object_height_cm = None
            self.samples.clear()

    def feed(self, reading):
        if not self.appointment_id or not reading.get('prototype_mode'):
            return None
        height = self.surface.object_height(reading.get('distance_cm'))
        if height is None:
            self.samples.clear()
            self.live_object_height_cm = None
            return None
        self.live_object_height_cm = round(height, 1) if 5 <= height <= 23 else None
        if self.live_object_height_cm is None:
            self.samples.clear()
            return None
        self.samples.append(float(height))
        if len(self.samples) < 4 or max(self.samples) - min(self.samples) > 1.0:
            return None
        return {'object_height_cm': round(median(self.samples), 1)}
