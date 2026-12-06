from collections import deque
from statistics import median


class EmptySurface:
    """Learn the cleared surface at check-in and track a stable, more distant surface."""

    def __init__(self, minimum_distance):
        self.minimum_distance = minimum_distance
        self.distance = None
        self.samples = deque(maxlen=4)

    def object_height(self, distance):
        if not isinstance(distance, (int, float)) or not 2 <= distance <= 400:
            self.samples.clear()
            return None
        if self.distance is None or distance > self.distance + 1:
            if distance < self.minimum_distance:
                self.samples.clear()
                return None
            self.samples.append(distance)
            if len(self.samples) == 4 and max(self.samples) - min(self.samples) <= 1:
                self.distance = median(self.samples)
            return None
        self.samples.clear()
        return self.distance - distance
