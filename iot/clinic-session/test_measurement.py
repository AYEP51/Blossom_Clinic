import unittest
from measurement import MeasurementGate
from prototype_height import PrototypeHeightGate


class MeasurementGateTest(unittest.TestCase):
    def test_requires_selected_patient_empty_scale_calibration_and_stable_reading(self):
        gate = MeasurementGate()
        gate.select(42)
        common = {'height_calibrated': True, 'weight_calibrated': True, 'weight_connected': True}
        self.assertIsNone(gate.feed({**common, 'weight_kg': 60, 'height_cm': 170}))
        gate.feed({**common, 'weight_kg': 0, 'height_cm': None})
        for _ in range(4):
            result = gate.feed({**common, 'weight_kg': 60.2, 'height_cm': 170.1})
        self.assertEqual(result, {'height_cm': 170.1, 'weight_kg': 60.2})
        gate.select(43)
        self.assertIsNone(gate.feed({**common, 'weight_kg': 60.2, 'height_cm': 170.1}))

    def test_rejects_uncalibrated_or_unstable_reading(self):
        gate = MeasurementGate()
        gate.select(42)
        common = {'height_calibrated': True, 'weight_calibrated': True, 'weight_connected': True}
        gate.feed({**common, 'weight_kg': 0, 'height_cm': None})
        self.assertIsNone(gate.feed({**common, 'height_calibrated': False, 'weight_kg': 70, 'height_cm': 180}))
        for weight in (70, 74, 71, 75):
            self.assertIsNone(gate.feed({**common, 'weight_kg': weight, 'height_cm': 180}))

    def test_height_only_without_load_cell(self):
        gate = MeasurementGate()
        gate.select(42)
        common = {'height_calibrated': True, 'weight_calibrated': False, 'weight_connected': False, 'weight_kg': None}
        gate.feed({**common, 'height_cm': None})
        for _ in range(4):
            result = gate.feed({**common, 'height_cm': 168.4})
        self.assertEqual(result, {'height_cm': 168.4})

    def test_prototype_object_requires_qr_selection_empty_then_stable_samples(self):
        gate = PrototypeHeightGate()
        empty = {'prototype_mode': True, 'distance_cm': 25.0, 'height_cm': None}
        object_reading = {'prototype_mode': True, 'distance_cm': 15.0, 'height_cm': None}
        self.assertIsNone(gate.feed(object_reading))
        gate.select(42)
        for _ in range(4):
            self.assertIsNone(gate.feed(empty))
        for _ in range(4):
            result = gate.feed(object_reading)
        self.assertEqual(result, {'object_height_cm': 10.0})
        self.assertEqual(gate.live_object_height_cm, 10.0)
        gate.select(43)
        self.assertIsNone(gate.feed(object_reading))

    def test_low_mount_waits_until_bottle_is_removed_for_baseline(self):
        gate = PrototypeHeightGate()
        gate.select(42)
        bottle = {'prototype_mode': True, 'distance_cm': 3.0}
        empty = {'prototype_mode': True, 'distance_cm': 10.5}
        for _ in range(5):
            self.assertIsNone(gate.feed(bottle))
        self.assertIsNone(gate.baseline_distance_cm)
        for _ in range(4):
            self.assertIsNone(gate.feed(empty))
        self.assertEqual(gate.baseline_distance_cm, 10.5)
        for _ in range(4):
            result = gate.feed(bottle)
        self.assertEqual(result, {'object_height_cm': 7.5})

    def test_reconnect_recalibrates_after_sensor_mount_moves(self):
        gate = PrototypeHeightGate()
        gate.select(42)
        for _ in range(4):
            gate.feed({'prototype_mode': True, 'distance_cm': 10.5})
        self.assertEqual(gate.baseline_distance_cm, 10.5)
        gate.select(None)
        gate.select(42)
        self.assertIsNone(gate.baseline_distance_cm)
        for _ in range(4):
            gate.feed({'prototype_mode': True, 'distance_cm': 25.0})
        self.assertEqual(gate.baseline_distance_cm, 25.0)
        for _ in range(4):
            result = gate.feed({'prototype_mode': True, 'distance_cm': 17.5})
        self.assertEqual(result, {'object_height_cm': 7.5})

    def test_prototype_height_and_weight_captures_both_stable_readings(self):
        gate = PrototypeHeightGate()
        gate.select(99)
        empty = {'prototype_mode': True, 'distance_cm': 20.0, 'weight_connected': True, 'weight_calibrated': True, 'weight_kg': 0.005}
        height_only = {'prototype_mode': True, 'distance_cm': 10.0, 'weight_connected': True, 'weight_calibrated': True, 'weight_kg': 0.005}
        both = {'prototype_mode': True, 'distance_cm': 10.0, 'weight_connected': True, 'weight_calibrated': True, 'weight_kg': 0.505}
        for _ in range(4):
            self.assertIsNone(gate.feed(empty))
        self.assertEqual(gate.baseline_distance_cm, 20.0)
        self.assertEqual(gate.baseline_weight_kg, 0.005)
        for _ in range(4):
            self.assertIsNone(gate.feed(height_only))
        self.assertIsNone(gate.live_object_weight_kg)
        for _ in range(4):
            result = gate.feed(both)
        self.assertEqual(result, {'object_height_cm': 10.0, 'object_weight_kg': 0.5})
        self.assertEqual(gate.live_object_height_cm, 10.0)
        self.assertEqual(gate.live_object_weight_kg, 0.5)

    def test_prototype_detects_short_and_light_objects(self):
        gate = PrototypeHeightGate()
        gate.select(101)
        empty = {'prototype_mode': True, 'distance_cm': 18.0, 'weight_connected': True, 'weight_calibrated': True, 'weight_kg': 0.001}
        short_light = {'prototype_mode': True, 'distance_cm': 16.5, 'weight_connected': True, 'weight_calibrated': True, 'weight_kg': 0.009}
        for _ in range(4):
            self.assertIsNone(gate.feed(empty))
        self.assertEqual(gate.baseline_distance_cm, 18.0)
        for _ in range(4):
            result = gate.feed(short_light)
        self.assertEqual(result, {'object_height_cm': 1.5, 'object_weight_kg': 0.008})
        self.assertEqual(gate.live_object_height_cm, 1.5)
        self.assertEqual(gate.live_object_weight_kg, 0.008)


if __name__ == '__main__':
    unittest.main()
