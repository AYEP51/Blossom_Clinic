"""Stable object-height samples for the labelled prototype demonstration only."""
from collections import deque
from statistics import median


class PrototypeHeightGate:
    def __init__(self):
        self.appointment_id = None
        self.baseline_samples = deque(maxlen=4)
        self.baseline_distance_cm = None
        self.live_object_height_cm = None
        self.samples = deque(maxlen=5)

    def select(self, appointment_id):
        if self.appointment_id != appointment_id:
            self.appointment_id = appointment_id
            self.baseline_samples.clear()
            self.baseline_distance_cm = None
            self.live_object_height_cm = None
            self.samples.clear()

    def feed(self, reading):
        if not self.appointment_id or not reading.get('prototype_mode'):
            return None
        distance = reading.get('distance_cm')
        if not isinstance(distance, (int, float)) or not 2 <= distance <= 400:
            self.live_object_height_cm = None
            self.samples.clear()
            return None
        if self.baseline_distance_cm is None:
            # Wait for the empty surface; a bottle already under the sensor
            # can produce a near-field reading around 3 cm.
            if distance < 8:
                self.baseline_samples.clear()
                return None
            self.baseline_samples.append(float(distance))
            if len(self.baseline_samples) == 4 and max(self.baseline_samples) - min(self.baseline_samples) <= 1.0:
                self.baseline_distance_cm = median(self.baseline_samples)
            return None
        height = self.baseline_distance_cm - float(distance)
        self.live_object_height_cm = round(height, 1) if 5 <= height <= 23 else None
        if self.live_object_height_cm is None:
            self.samples.clear()
            return None
        self.samples.append(float(height))
        if len(self.samples) < 4 or max(self.samples) - min(self.samples) > 1.0:
            return None
        return {'object_height_cm': round(median(self.samples), 1)}
