"""Guard against assigning a bystander's readings to the scanned patient."""
from collections import deque
from statistics import median
from surface import EmptySurface


class MeasurementGate:
    def __init__(self):
        self.appointment_id = None
        self.saw_empty = False
        self.using_weight = None
        self.samples = deque(maxlen=5)

    def select(self, appointment_id):
        if self.appointment_id != appointment_id:
            self.appointment_id = appointment_id
            self.saw_empty = False
            self.surface = EmptySurface(52)
            self.using_weight = None
            self.samples.clear()

    def feed(self, reading):
        if not self.appointment_id or not reading.get('height_calibrated'):
            return None
        weight, height = reading.get('weight_kg'), reading.get('height_cm')
        if 'distance_cm' in reading:
            height = self.surface.object_height(reading['distance_cm'])
            if self.surface.distance is None:
                self.samples.clear()
                return None
            if height is not None and abs(height) <= 1:
                height = None
        use_weight = bool(reading.get('weight_connected') and reading.get('weight_calibrated'))
        if self.using_weight is not None and self.using_weight != use_weight:
            self.saw_empty = False
            self.samples.clear()
        self.using_weight = use_weight
        if (use_weight and isinstance(weight, (int, float)) and weight < 5) or (not use_weight and height is None):
            self.saw_empty = True
            self.samples.clear()
            return None
        if not self.saw_empty or not isinstance(height, (int, float)):
            self.samples.clear()
            return None
        if not 50 <= height <= 230 or (use_weight and (not isinstance(weight, (int, float)) or not 10 <= weight <= 350)):
            self.samples.clear()
            return None
        self.samples.append((float(weight) if use_weight else None, float(height)))
        if len(self.samples) < 4:
            return None
        weights, heights = zip(*self.samples)
        if (use_weight and max(weights) - min(weights) > 1.0) or max(heights) - min(heights) > 2.0:
            return None
        result = {'height_cm': round(median(heights), 1)}
        if use_weight:
            result['weight_kg'] = round(median(weights), 1)
        return result
