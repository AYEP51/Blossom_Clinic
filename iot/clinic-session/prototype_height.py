"""Stable object-height & optional object-weight samples for the labelled prototype demo."""
from collections import deque
from statistics import median


from surface import EmptySurface


class PrototypeHeightGate:
    def __init__(self):
        self.appointment_id = None
        self.surface = EmptySurface(8)
        self.live_object_height_cm = None
        self.samples = deque(maxlen=5)
        self.baseline_weight_kg = None
        self.empty_weight_samples = deque(maxlen=4)
        self.live_object_weight_kg = None
        self.weight_samples = deque(maxlen=5)

    @property
    def baseline_distance_cm(self):
        return self.surface.distance

    def select(self, appointment_id):
        if self.appointment_id != appointment_id:
            self.appointment_id = appointment_id
            self.surface = EmptySurface(8)
            self.live_object_height_cm = None
            self.samples.clear()
            self.baseline_weight_kg = None
            self.empty_weight_samples.clear()
            self.live_object_weight_kg = None
            self.weight_samples.clear()

    def feed(self, reading):
        if not self.appointment_id or not reading.get('prototype_mode'):
            return None
        use_weight = bool(
            reading.get('weight_connected')
            and reading.get('weight_calibrated')
            and isinstance(reading.get('weight_kg'), (int, float))
        )
        if use_weight and self.surface.distance is None:
            self.empty_weight_samples.append(float(reading['weight_kg']))
        height = self.surface.object_height(reading.get('distance_cm'))
        if use_weight and self.surface.distance is not None and self.baseline_weight_kg is None and self.empty_weight_samples:
            self.baseline_weight_kg = round(median(self.empty_weight_samples), 3)
        if height is None:
            self.samples.clear()
            self.weight_samples.clear()
            self.live_object_height_cm = None
            self.live_object_weight_kg = None
            return None
        self.live_object_height_cm = round(height, 1) if 5 <= height <= 23 else None
        if self.live_object_height_cm is None:
            self.samples.clear()
            self.weight_samples.clear()
            self.live_object_weight_kg = None
            return None
        if not use_weight:
            self.live_object_weight_kg = None
            self.weight_samples.clear()
            self.samples.append(float(height))
            if len(self.samples) < 4 or max(self.samples) - min(self.samples) > 1.0:
                return None
            return {'object_height_cm': round(median(self.samples), 1)}
        net_weight = max(0.0, float(reading['weight_kg']) - (self.baseline_weight_kg or 0.0))
        self.live_object_weight_kg = round(net_weight, 3) if 0.02 <= net_weight <= 20.0 else None
        if self.live_object_weight_kg is None:
            self.samples.clear()
            self.weight_samples.clear()
            return None
        self.samples.append(float(height))
        self.weight_samples.append(float(net_weight))
        if (
            len(self.samples) < 4
            or max(self.samples) - min(self.samples) > 1.0
            or max(self.weight_samples) - min(self.weight_samples) > 0.15
        ):
            return None
        return {
            'object_height_cm': round(median(self.samples), 1),
            'object_weight_kg': round(median(self.weight_samples), 3),
        }
